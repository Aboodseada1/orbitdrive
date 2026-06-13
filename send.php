<?php
// Accepts multipart: phone, files[] ; forwards each file to WAHA
header('Content-Type: application/json');
$cfg = require __DIR__.'/config.php';
function fail($msg,$code=400){ http_response_code(200); echo json_encode(['ok'=>false,'error'=>$msg,'code'=>$code]); exit; }
$rawPhone = $_POST['phone'] ?? '';
$phone = preg_replace('/\D+/','', $rawPhone);
if ($phone && !str_ends_with($phone, '@c.us')) {
  $chatId = $phone . '@c.us';
} else {
  $chatId = $phone;
}
if (!$phone || strlen($phone) < 8 || strlen($phone) > 15) fail('Invalid phone number. Use digits with country code.');
if (empty($_FILES['files'])) fail('No files provided.');
$maxBytes = max(1,intval($cfg['MAX_FILE_MB'] ?? 25))*1024*1024;
$sent = 0; $errors=[]; $attemptLog=[];
// Ensure uploads dir exists
$uploadsDir = __DIR__ . '/uploads';
if (!is_dir($uploadsDir)) { @mkdir($uploadsDir, 0775, true); }
if (!is_writable($uploadsDir)) { @chmod($uploadsDir, 0775); }
if (!is_writable($uploadsDir)) {
  fail('Uploads directory not writable: '.$uploadsDir.' (owner: '.@get_current_user().')', 500);
}

for ($i=0; $i < count($_FILES['files']['name']); $i++) {
  if (!isset($_FILES['files']['error'][$i]) || $_FILES['files']['error'][$i] !== UPLOAD_ERR_OK) { $errors[]='Upload error on file '.($i+1); continue; }
  $tmp = $_FILES['files']['tmp_name'][$i];
  $name = basename($_FILES['files']['name'][$i]);
  $size = intval($_FILES['files']['size'][$i]);
  // Skip hidden dotfiles commonly present when selecting folders
  if (strlen($name) && $name[0] === '.') { $errors[] = "$name skipped (hidden file)"; continue; }
  if ($size <= 0 || $size > $maxBytes) { $errors[]="$name exceeds size limit"; continue; }
  // Persist file to a public URL and prefer send-by-URL (more compatible across WAHA versions)
  $safeName = uniqid('f_', true) . '_' . preg_replace('/[^A-Za-z0-9._-]/','_', $name);
  $dest = $uploadsDir . '/' . $safeName;
  $moved = @move_uploaded_file($tmp, $dest);
  if (!$moved) {
    // Fallback copy if move_uploaded_file fails due to tmp restrictions
    $data = @file_get_contents($tmp);
    if ($data !== false && @file_put_contents($dest, $data) !== false) {
      $moved = true;
    }
  }
  if (!$moved) { $errors[] = "Failed saving $name (perm? tmp?)"; continue; }
  $publicUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'upload.scorpion.codes') . '/uploads/' . rawurlencode($safeName);

  // Choose primary endpoint by MIME type
  $base = rtrim($cfg['WAHA_URL'], '/');
  $session = $cfg['WAHA_SESSION'];
  $mime = mime_content_type($dest) ?: mime_content_type($tmp) ?: 'application/octet-stream';
  $isImage = str_starts_with($mime, 'image/');
  $isVideo = str_starts_with($mime, 'video/');
  $isAudio = str_starts_with($mime, 'audio/');
  $primary = $isImage ? 'sendImage' : ($isVideo ? 'sendVideo' : ($isAudio ? 'sendVoice' : 'sendFile'));
  $fieldsCommon = [
    'session' => $session,
    'phone'   => $phone,
    'chatId'  => $chatId,
    'caption' => $name
  ];
  $jsonByUrl = [
    'chatId' => $chatId,
    'file'   => ['mimetype'=>$mime,'filename'=>$name,'url'=>$publicUrl],
    'reply_to' => null,
    'caption' => $name,
    'session' => $session,
    'sessionName' => $session
  ];
  $endpoints = [
    // EXACT per Swagger: JSON body to /api/sendFile
    ['url'=>"$base/api/sendFile", 'json'=>[
      'chatId'=>$chatId,
      'file'=>['mimetype'=>$mime,'filename'=>$name,'url'=>$publicUrl],
      'reply_to'=>null,
      'caption'=>$name,
      'session'=>$session
    ]],
    // Also try messages namespace by URL (some builds)
    ['url'=>"$base/api/messages/send-file-by-url", 'json'=>$jsonByUrl],
    ['url'=>"$base/api/sessions/$session/messages/send-file-by-url", 'json'=>$jsonByUrl],
    ['url'=>"$base/api/$session/messages/send-file-by-url", 'json'=>$jsonByUrl],
    // Multipart fallbacks
    ['url'=>"$base/api/$primary", 'multipart'=>true, 'fileField'=> $primary==='sendVoice'?'voice':($primary==='sendImage'?'image':($primary==='sendVideo'?'video':'file')), 'fields'=>array_merge($fieldsCommon,['sessionName'=>$session]), 'filePath'=>$dest, 'fileName'=>$name],
    ['url'=>"$base/api/sendFile", 'multipart'=>true, 'fileField'=>'file', 'fields'=>array_merge($fieldsCommon,['sessionName'=>$session]), 'filePath'=>$dest, 'fileName'=>$name],
  ];
  $ok = false; $lastErr = '';
  foreach ($endpoints as $ep) {
    $ch = curl_init();
    $apiPlain = $cfg['WAHA_API_KEY_PLAIN'] ?? $cfg['WAHA_API_KEY'];
    $apiToken = $cfg['WAHA_API_KEY'];
    $headers = [
      'X-API-KEY: '.$apiPlain,
      'Authorization: Bearer '.$apiToken,
      'X-Session: '.$session,
      'X-Session-Name: '.$session
    ];
    if (!empty($ep['multipart'])) {
      $cfile = new CURLFile($ep['filePath'], mime_content_type($ep['filePath'])?:'application/octet-stream', $ep['fileName']);
      $post = $ep['fields'];
      $post[$ep['fileField']] = $cfile;
      curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    } else if (!empty($ep['json'])) {
      curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($headers, ['Content-Type: application/json']));
      curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($ep['json']));
    }
    // Ensure session is also present as query param – some builds require it strictly in URL
    $finalUrl = $ep['url'];
    if (strpos($finalUrl, 'session=') === false && strpos($finalUrl, 'sessionName=') === false) {
      $finalUrl .= (str_contains($finalUrl, '?') ? '&' : '?') . 'session=' . urlencode($session);
    }
    curl_setopt_array($ch, [
      CURLOPT_URL => $finalUrl,
      CURLOPT_POST => true,
      CURLOPT_HTTPHEADER => $headers,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT => 25,
    ]);
    $resp = curl_exec($ch);
    if ($resp === false) { $lastErr = curl_error($ch); curl_close($ch); continue; }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code >= 200 && $code < 300) { $ok = true; $attemptLog[] = ['url'=>$finalUrl,'status'=>$code,'ok'=>true]; break; }
    $lastErr = 'HTTP '.$code.' '.$resp;
    $attemptLog[] = ['url'=>$finalUrl,'status'=>$code,'ok'=>false,'resp'=>$resp];
  }
  if ($ok) { $sent++; @unlink($dest); } else { $errors[] = "$name: $lastErr"; }
}
if ($sent>0) echo json_encode(['ok'=>true,'sent'=>$sent,'errors'=>$errors,'attempts'=>$attemptLog]);
else echo json_encode(['ok'=>false,'error'=>$errors?implode('; ',$errors):'Failed to send','attempts'=>$attemptLog,'code'=>400]);
exit;
