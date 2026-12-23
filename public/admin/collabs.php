<?php
/* Texts + images of the page /collabs (all roles). Fields + defaults: app/collabs.php */
require __DIR__ . '/../../app/bootstrap.php';

view('admin/page-editor', ['page' => 'collabs', 'user' => require_login()]);
