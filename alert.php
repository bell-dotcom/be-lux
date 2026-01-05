<?php
require_once __DIR__ . '/helpers.php';

$flash = get_flash();
if (empty($flash)) return;

$jsArray = [];
foreach ($flash as $f) {
    $msg = $f['msg'] ?? '';
    $type = $f['type'] ?? 'info';
    $icon = 'info';
    if ($type === 'success') $icon = 'success';
    if ($type === 'error') $icon = 'error';
    if ($type === 'warning') $icon = 'warning';
    $jsArray[] = [
        'text' => $msg,
        'icon' => $icon,
    ];
}

?>
<script>
(function(){
  const msgs = <?= json_encode($jsArray, JSON_UNESCAPED_UNICODE) ?>;
  if (typeof swal === 'function') {
    msgs.forEach(m => swal({ text: m.text, icon: m.icon }));
  } else {
    msgs.forEach(m => alert(m.text));
  }
})();
</script>