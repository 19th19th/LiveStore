<?php
/**
 * @package		OpenCart
 * @author		Daniel Kerr
 * @copyright	Copyright (c) 2005 - 2017, OpenCart, Ltd. (https://www.opencart.com/)
 * @license		https://opensource.org/licenses/GPL-3.0
 * @link		https://www.opencart.com
*/

/**
* Log class
*/
class Log {
	private $file;
	
	/**
	 * Constructor
	 *
	 * @param	string	$filename
 	*/
	public function __construct($filename) {
		$this->file = DIR_LOGS . $filename;

		if (!is_file($this->file)) {
			$handle = fopen($this->file, 'a');

			if ($handle) {
				fclose($handle);
			}
		}
	}
	
	/**
     * 
     *
     * @param	string	$message
     */
	public function write($message) {
		file_put_contents($this->file, date('Y-m-d G:i:s') . ' - ' . print_r($message, true) . "\n", FILE_APPEND | LOCK_EX);
	}
}