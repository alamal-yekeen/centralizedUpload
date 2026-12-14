<?php
declare(strict_types=1);
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Upload Configurations</title>
<link rel="stylesheet" href="assets/css/upload.css">
</head>
<body>
<div class="wrap">
  <h1>Upload Configurations</h1>
  <p><a href="index.php">← Upload</a> | <a href="uploads.php">Upload History</a></p>

  <button id="btnNew">+ New Configuration</button>

  <table id="cfgGrid" class="grid">
    <thead>
      <tr><th>ID</th><th>Title</th><th>Name</th><th>Status</th><th>Actions</th></tr>
    </thead>
    <tbody></tbody>
  </table>
</div>

<div id="modal" class="modal" hidden>
  <div class="modal-box">
    <h2 id="modalTitle">New Configuration</h2>
    <input type="hidden" id="cfgId">

    <label>Title<br><input id="cfgTitle" type="text" maxlength="255"></label>
    <label>Name (slug: a-z0-9_-)<br><input id="cfgName" type="text" maxlength="64"></label>
    <label>Status<br>
      <select id="cfgStatus">
        <option value="1">Active</option>
        <option value="0">Inactive</option>
      </select>
    </label>

    <label>Config JSON
      <textarea id="cfgJson" rows="14" spellcheck="false"></textarea>
    </label>

    <div class="row">
      <button id="btnValidateJson" type="button">Validate JSON</button>
      <button id="btnLoadSample" type="button">Load Sample</button>
    </div>

    <div class="row">
      <button id="btnSave" type="button">Save</button>
      <button id="btnCancel" type="button">Cancel</button>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="assets/js/configs.js"></script>
</body>
</html>