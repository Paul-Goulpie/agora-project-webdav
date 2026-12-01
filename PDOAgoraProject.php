<?php
use Sabre\DAV\Auth\Backend\AbstractBasic;

class PDOAgoraProject extends AbstractBasic {
	
	protected $pdo;
	public $tableName = 'ap_user';
	private $idUser;
	
	function __construct(\PDO $pdo, $tableName = 'ap_user') {	
		$this->pdo = $pdo;
        $this->tableName = $tableName;	
        $this->idUser = -1;
	}
	
	function validateUserPass($username, $password)
	{
		$result = false;
		$stmt = $this->pdo->prepare('SELECT password,_id FROM '.$this->tableName.' WHERE login = ?');
		$stmt->execute([$username]);
		$result_db = $stmt->fetch();
		if ($result_db === false)
			return false;
		$hashPassDb = $result_db['password'];

		if (password_verify($password,$hashPassDb) || hash_equals((string) $hashPassDb, self::legacyPasswordHash($password)))
		{
			$result = true;
			$this->idUser = $result_db['_id'];
		}
		
		return $result;
	}	
	
	/**
	 * Salted SHA-1 hash of Agora-Project before password_hash() (removed
	 * from Agora in 2025: MdlUser::passwordSha1). Accounts whose password
	 * was not changed since still store it. Kept here so that the plugin
	 * does not depend on Agora's internal classes.
	 */
	static function legacyPasswordHash($password)
	{
		$salt = (!defined('AGORA_SALT') || empty(AGORA_SALT)) ? 'Ag0rA-Pr0j3cT' : AGORA_SALT;
		return sha1($salt.sha1($password));
	}

	function getIdUser()
	{
		return $this->idUser;		
	}
}