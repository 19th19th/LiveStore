<?php
namespace Cache;
class File {
	private $expire;

	public function __construct($expire = 3600) {
		$this->expire = $expire;
	}

	public function get($key) {
		$file = $this->getFile($key);

		if (is_file($file) && @filemtime($file) > time()) {
			return json_decode(@file_get_contents($file), true);
		}

		return false;
	}

	public function set($key, $value) {
		$file = $this->getFile($key);

		@unlink($file);

		if (@file_put_contents($file, json_encode($value), LOCK_EX)) {
			@touch($file, time() + $this->expire);
		}
	}

	public function delete($key) {
		if ($key == '*') {
			$files = glob(DIR_CACHE . 'cache.*');
		} else {
			$files = glob(DIR_CACHE . 'cache.' . $this->clean($key) . '.*');
		}

		if ($files) {
			foreach ($files as $file) {
				@unlink($file);
			}
		}
	}

	public function __destruct() {
		if (mt_rand(1, 100) != 1) {
			return;
		}

		$files = glob(DIR_CACHE . 'cache.*');

		if ($files) {
			foreach ($files as $file) {
				$time = substr(strrchr($file, '.'), 1);

				if ($time === '0') {
					$time = @filemtime($file);
				}

				if ($time < time()) {
					@unlink($file);
				}
			}
		}
	}

	private function clean($key) {
		return preg_replace('/[^A-Z0-9\._-]/i', '', $key);
	}

	private function getFile($key) {
		return DIR_CACHE . 'cache.' . $this->clean($key) . '.0';
	}
}