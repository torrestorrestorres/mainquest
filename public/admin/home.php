<?php
/* Texts + images of the landing page (all roles). Fields + defaults: app/home.php */
require __DIR__ . '/../../app/bootstrap.php';

view('admin/page-editor', ['page' => 'home', 'user' => require_login()]);
