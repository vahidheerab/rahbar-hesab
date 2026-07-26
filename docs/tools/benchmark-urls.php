<?php
/**
 * Benchmark multiple frontend URLs by spawning query-audit.php per URL.
 *
 * Usage:
 * php docs/tools/benchmark-urls.php /lastrahbar/ /lastrahbar/product/example/
 * php docs/tools/benchmark-urls.php --file=docs/tools/benchmark-urls.txt
 * php docs/tools/benchmark-urls.php --user=1 /lastrahbar/
 */

$root = dirname(__DIR__, 2);
$audit = __DIR__ . DIRECTORY_SEPARATOR . 'query-audit.php';
$urls = [];
$user_arg = '';

foreach (array_slice($argv, 1) as $arg) {
	if (preg_match('/^--user=([0-9]+)$/', $arg, $m)) {
		$user_arg = ' --user=' . (int) $m[1];
		continue;
	}

	if (preg_match('/^--file=(.+)$/', $arg, $m)) {
		$file = $m[1];
		if (!is_file($file)) {
			fwrite(STDERR, 'File not found: ' . $file . PHP_EOL);
			exit(1);
		}
		foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
			$line = trim($line);
			if ($line !== '' && $line[0] !== '#') {
				$urls[] = $line;
			}
		}
		continue;
	}

	$urls[] = $arg;
}

if (!$urls) {
	fwrite(STDERR, 'Pass URLs or --file=path.' . PHP_EOL);
	exit(1);
}

echo implode("\t", ['url', 'status', 'queries', 'html_bytes', 'db_ms', 'option_reads', 'writes']) . PHP_EOL;

foreach ($urls as $url) {
	$cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($audit) . ' ' . escapeshellarg($url) . ' --all-options' . $user_arg;
	$output = [];
	$exit_code = 0;
	exec($cmd, $output, $exit_code);

	$text = implode("\n", $output);

	$row = [
		'url' => $url,
		'status' => value_after_label($text, 'Status'),
		'queries' => value_after_label($text, 'Queries'),
		'html_bytes' => value_after_label($text, 'HTML bytes'),
		'db_ms' => value_after_label($text, 'DB time ms'),
		'option_reads' => count_option_reads($text),
		'writes' => count_writes($text),
	];

	if ($exit_code !== 0) {
		$row['status'] = 'exit_' . $exit_code;
	}

	echo implode("\t", $row) . PHP_EOL;
}

function value_after_label($text, $label) {
	if (preg_match('/^' . preg_quote($label, '/') . ':\s*(.+)$/m', $text, $m)) {
		return trim($m[1]);
	}

	return '';
}

function count_option_reads($text) {
	if (!preg_match('/Top option reads:\n(.+?)\n\nTop individual queries:/s', $text, $m)) {
		return 0;
	}

	$count = 0;
	foreach (explode("\n", trim($m[1])) as $line) {
		if (preg_match('/^\d+x\s+/', $line)) {
			$count++;
		}
	}

	return $count;
}

function count_writes($text) {
	$count = 0;
	if (preg_match_all('/^\d+(?:\.\d+)?ms \| (INSERT|UPDATE|DELETE|ALTER|CREATE|DROP|REPLACE)\b/im', $text, $m)) {
		$count += count($m[0]);
	}

	return $count;
}
