<?php declare(strict_types = 1);

// Run with php tests/latest-values.php [modules directory] [Zabbix frontend directory].
if (PHP_SAPI !== 'cli') {
	exit;
}

$root = $argv[1] ?? dirname(__DIR__, 2);
$ui = $argv[2] ?? '/usr/share/zabbix';
require $ui.'/include/defines.inc.php';
require $ui.'/include/classes/api/managers/CHistoryManager.php';

function check(bool $ok, string $message): void {
	if (!$ok) {
		throw new RuntimeException($message);
	}
}

class CSettingsHelper {
	const HISTORY_PERIOD = 'history_period';
	public static function get($field) { return '1d'; }
}
function timeUnitToSeconds($value) { return 86400; }

class API {
	public static array $calls = [];
	public static array $denied = [];
	public static function Item(): self { return new self(); }
	public function get(array $options): array {
		self::$calls[] = $options;
		$rows = [];
		foreach (array_diff($options['itemids'], self::$denied) as $id) {
			$type = [2 => ITEM_VALUE_TYPE_STR, 3 => ITEM_VALUE_TYPE_TEXT, 4 => ITEM_VALUE_TYPE_FLOAT,
				5 => ITEM_VALUE_TYPE_TEXT, 900 => ITEM_VALUE_TYPE_BINARY][$id] ?? ITEM_VALUE_TYPE_UINT64;
			$row = ['itemid' => (string) $id, 'value_type' => (string) $type, 'name' => 'Metric '.$id,
				'lastvalue' => 'standard', 'lastclock' => '100'];
			$rows[$id] = array_intersect_key($row, array_flip($options['output']));
		}
		return !empty($options['preservekeys']) ? $rows : array_values($rows);
	}
}

class Manager {
	public static $history;
	public static function History() { return self::$history; }
}

// Match the actual installed Zabbix history method signature, without a database.
class FixtureHistory extends CHistoryManager {
	public array $calls = [];
	public bool $fail = false;

	public function getAggregatedValues(array $items, int $function, int $time_from, ?int $time_to = null): ?array {
		check($function === AGGREGATE_LAST, 'Expected latest samples');
		check(count($items) <= 500, 'Batch too large');
		$this->calls[] = [array_column($items, 'itemid'), $time_from, $time_to];
		if ($this->fail) {
			return null;
		}
		$result = [];
		foreach ($items as $item) {
			$id = $item['itemid'];
			check($item['source'] === 'history' && !in_array($id, API::$denied), 'Invalid history scope');
			if (in_array($id, [4, 5]) || ($id == 2 && $time_to === null)) {
				continue;
			}
			$value = [1 => '18446744073709551615', 2 => 'slow', 3 => '[{"Name":"test"}]'][$id] ?? '0';
			$result[$id] = ['clock' => (string) $time_from, 'value' => $value];
		}
		return $result;
	}
}

foreach ([
	'zabbix-module-docker' => 'MonitorDocker',
	'zabbix-module-wmvare-monitoring' => 'VMwareMonitoring',
	'zabbix-module-netapp-monitoring' => 'NetAppMonitoring',
	'FortiGateOverview' => 'FortiGateOverview'
] as $folder => $namespace) {
	require $root.'/'.$folder.'/includes/common/LatestValues.php';
	$class = 'Modules\\'.$namespace.'\\Includes\\Common\\LatestValues';
	API::$calls = [];
	API::$denied = [6];
	$history = Manager::$history = new FixtureHistory();
	$options = ['output' => ['name', 'lastvalue', 'lastclock'], 'itemids' => range(1, 502),
		'hostids' => ['12'], 'monitored' => true, 'preservekeys' => true, 'selectTags' => ['tag', 'value']];
	$rows = $class::get($options);
	$metadata = $options;
	$metadata['output'] = ['name', 'itemid', 'value_type'];
	check(API::$calls === [$metadata], 'Unexpected API query or permission scope');
	check(count($rows) === 501 && !isset($rows[6]) && isset($rows[502]), 'Preserve visible keys');
	check(count($history->calls) === 3 && $history->calls[1][0] === ['2', '4', '5'], 'Retry missing IDs only');
	check($history->calls[1][2] + 1 === $history->calls[0][1]
		&& $history->calls[0][1] - $history->calls[1][1] === 86400 - 900, 'History interval boundaries');
	check($rows[1]['lastvalue'] === '18446744073709551615' && $rows[2]['lastvalue'] === 'slow'
		&& $rows[3]['lastvalue'] === '[{"Name":"test"}]', 'Preserve text and numeric precision');
	check($rows[4]['lastvalue'] === '0' && $rows[5]['lastvalue'] === '' && $rows[5]['lastclock'] === '0',
		'Missing-value defaults');
	API::$denied[] = 1;
	$clocks = $class::get(['output' => ['lastclock'], 'itemids' => [1, 2, 5]]);
	check($clocks === [['lastclock' => $rows[2]['lastclock']], ['lastclock' => '0']]
		&& count($history->calls) === 3 && count(API::$calls) === 2, 'Cache rechecks permissions and output fields');
	check($class::get(['output' => ['lastvalue'], 'itemids' => [900]]) === [['lastvalue' => 'standard']],
		'Special item fallback');
	$history->fail = true;
	check($class::get(['output' => ['lastvalue'], 'itemids' => [901]]) === [['lastvalue' => 'standard']],
		'Unavailable history fallback');
	echo $namespace." native batch contract passed.\n";
}
