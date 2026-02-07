<?php

function redirect($page)
{
  header("Location: {$page}");
  exit;
}

function setFlashMessage($message, $type = 'info')
{
  $_SESSION['flash_message'] = $message;
  $_SESSION['flash_type'] = $type;
}

function getFlashMessage()
{
  if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    $type = $_SESSION['flash_type'] ?? 'info';
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
    return ['message' => $message, 'type' => $type];
  }
  return null;
}
