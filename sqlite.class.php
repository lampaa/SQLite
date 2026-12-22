<?php

class SQLite {
	public $file;
	public $db;
	public $query;
	public $prepare;
	private $bindings = array();
	public $error;
	//
	const IS_INT = 1;
	const IS_STR = 2;
	const ASSOC = 1;
	const NUM = 2;
	const BOTH = 3;

	function __construct($base, $mode = 0666, $auto = true) {
		$this->db_file = $base;
		$this->mode = $mode;
		return $auto ? $this->open($mode) : true;
	}

	function open($mode = null) {
		if($this->db instanceof PDO) return $this->db;
		if(!$this->db_file) return FALSE;
		if(is_file($this->db_file) === false && file_exists($this->db_file)) return FALSE;
		if($mode !== null) $this->mode = $mode;

		try {
			$this->db = new PDO('sqlite:' . $this->db_file, null, null, array(
				PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
				PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_BOTH
			));
			return $this->db;
		}
		catch(PDOException $e) {
			$this->error = $e->getMessage();
			return FALSE;
		}
	}

	function close() {
		$this->error = '';
		$this->db = null;
		return true;
	}

	function query($query) {
		if(!$this->db instanceof PDO) {
			$this->error = '[ERROR] No Db Handler';
			$this->query = false;
			return $this;
		}
		try {
			$this->query = $this->db->query($query);
		}
		catch(PDOException $e) {
			$this->error = $e->getMessage();
			$this->query = false;
		}
		return $this;
	}

	function fetch($type=SQLite::BOTH) {
		if($type == 1) {
			$type = PDO::FETCH_ASSOC;
		}
		elseif($type == 2) {
			$type = PDO::FETCH_NUM;
		}
		elseif($type == 3) {
			$type = PDO::FETCH_BOTH;
		}
		return $this->query ? $this->query->fetch($type) : false;
	}

	function fetchAll($type=SQLite::BOTH) {
		if($type == 1) {
			$type = PDO::FETCH_ASSOC;
		}
		elseif($type == 2) {
			$type = PDO::FETCH_NUM;
		}
		elseif($type == 3) {
			$type = PDO::FETCH_BOTH;
		}
		return $this->query ? $this->query->fetchAll($type) : array();
	}

	function prepare($query) {
		$this->prepare = $query;
		$this->bindings = array();
		return $this;
	}

	function bindParam($bind, $value, $types = '') {
		if($types == 1) {
			if(!is_int($value) && !preg_match('/^\d+$/', (string)$value)) return $this;
			$this->bindings[$bind] = array((string)$value, PDO::PARAM_INT);
		}
		elseif($types == 2) {
			if(!is_string($value) && !is_numeric($value)) return $this;
			$this->bindings[$bind] = array((string)$value, PDO::PARAM_STR);
		}
		elseif(!empty($types)) {
			if(is_string($types) && @preg_match($types, (string)$value)) {
				$this->bindings[$bind] = array((string)$value, PDO::PARAM_STR);
			}
		}
		return $this;
	}

	function execute() {
		if(!$this->db instanceof PDO) {
			$this->error = '[ERROR] No Db Handler';
			$this->query = false;
			return $this;
		}
		try {
			$statement = $this->db->prepare($this->prepare);
			foreach($this->bindings as $bind => $binding) {
				$statement->bindValue($bind, $binding[0], $binding[1]);
			}
			$statement->execute();
			$this->query = $statement;
			$this->error = '';
		}
		catch(PDOException $e) {
			$this->error = $e->getMessage();
			$this->query = false;
		}
		return $this;
	}

	function last_insert_id() {
		return $this->db ? $this->db->lastInsertId() : false;
	}

	function rows() {
		return $this->query ? $this->query->rowCount() : 0;
	}

	function getColumns($table) {
		$quotedTable = '"' . str_replace('"', '""', (string)$table) . '"';
		return $this->query("PRAGMA table_info(" . $quotedTable . ")")->fetchAll(SQLite::ASSOC);
	}

	function getTables() {
		return $this->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(SQLite::ASSOC);
	}

	function escape_string($string, $quotestyle='both') {
		$string = (string)$string;
		switch(strtolower($quotestyle)){
			case 'double':
			case 'd':
			case '"':
				return str_replace('"', '""', $string);
			case 'single':
			case 's':
			case "'":
				return str_replace("'", "''", $string);
			case 'both':
			case 'b':
			case '"\'':
			case '\'"':
				return str_replace(array('"', "'"), array('""', "''"), $string);
		}
		return str_replace(array('"', "'"), array('""', "''"), $string);
	}

	function error($error = null) {
		if(!$this->db) return '[ERROR] No Db Handler';
		return $error ?: $this->error;
	}
}
?>
