<?php

class Auth {
  private $user_storage;
  private $user = NULL;

  public function __construct(IStorage $user_storage) {
    $this->user_storage = $user_storage;
    
    if (isset($_SESSION["user"])) {
      $this->user = $_SESSION["user"];
    }
  }

  public function register($data) {
    $user = [
      'username' => $data['username'],
      'password' => password_hash($data['password'], PASSWORD_DEFAULT),
      'email' => $data['email'],
      'is_admin' => false,
      'created_at' => date('Y-m-d H:i:s')
    ];
    return $this->user_storage->add($user);
  }

  public function user_exists($username) {
    $user = $this->user_storage->findOne(['username' => $username]);
    return !is_null($user);
  }

  public function authenticate($username, $password) {
    $user = $this->user_storage->findOne(['username' => $username]);
    
    if (!$user || !password_verify($password, $user['password'])) {
      return NULL;
    }
    
    return $user;
  }

  public function is_authenticated() {
    return !is_null($this->user);
  }

  public function authorize($required_admin = false): bool {
    if (!$this->is_authenticated()) {
      return false;
    }

    if ($required_admin) {
      return $this->user['is_admin'] === true;
    }

    return true;
  }

  public function login($user) {
    $this->user = $user;
    $_SESSION["user"] = $user;
  }

  public function logout() {
    $this->user = NULL;
    unset($_SESSION["user"]);
  }

  public function authenticated_user() {
    return $this->user;
  }
}