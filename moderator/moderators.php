<?php
require_once __DIR__ . '/../config/config.php';
requireModerator();

$db = getDB();
$currentMod = getCurrentModerator();

// Get all active moderators
$moderators = $db->query("
    SELECT id, full_name, phone, referral_code, whatsapp, status 
    FROM moderators 
    WHERE status = 'active' 
    ORDER BY full_name ASC
")->fetchAll();

$pageTitle = 'Moderators Directory';
$currentModPage = 'moderators';
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto">
  <div class="bg-white rounded-2xl shadow-sm p-6 mb-6 border border-gray-100">
    <h2 class="font-extrabold text-gray-900 text-lg mb-1">Moderator Desk Directory</h2>
    <p class="text-sm text-gray-500">Contact and connect with other moderators of the BitMine platform.</p>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <?php foreach ($moderators as $m):
      $isSelf = ($m['id'] === $currentMod['id']);
    ?>
    <div class="bg-white rounded-2xl shadow-sm p-5 border border-gray-100 hover:shadow-md transition relative overflow-hidden flex flex-col justify-between">
      <?php if ($isSelf): ?>
      <div class="absolute top-0 right-0 bg-green-500 text-white text-[9px] font-extrabold px-3 py-1 rounded-bl-xl tracking-wider">
        YOU
      </div>
      <?php endif; ?>
      
      <div>
        <div class="flex items-center gap-3.5 mb-4">
          <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-green-500 to-emerald-400 text-white flex items-center justify-center font-black text-lg shadow-sm shadow-green-500/10">
            <?= strtoupper(substr($m['full_name'], 0, 1)) ?>
          </div>
          <div>
            <h3 class="font-extrabold text-gray-900 leading-tight"><?= clean($m['full_name']) ?></h3>
            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-green-50 border border-green-200 text-green-700 mt-1 font-mono">
              Code: <?= $m['referral_code'] ?>
            </span>
          </div>
        </div>

        <div class="space-y-2 text-xs text-gray-600 mb-5">
          <div class="flex justify-between items-center py-1 border-b border-gray-50">
            <span>Direct Phone</span>
            <span class="font-semibold text-gray-800"><?= clean($m['phone']) ?></span>
          </div>
          <div class="flex justify-between items-center py-1">
            <span>WhatsApp Desk</span>
            <span class="font-semibold text-gray-800">
              <?= $m['whatsapp'] ? clean($m['whatsapp']) : '<span class="text-gray-400 font-medium">Not set</span>' ?>
            </span>
          </div>
        </div>
      </div>

      <?php if ($m['whatsapp']): ?>
      <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $m['whatsapp']) ?>" target="_blank"
         class="w-full flex items-center justify-center gap-2 bg-[#25d366] hover:bg-[#20ba59] text-white font-bold text-xs py-3 rounded-xl transition duration-200 shadow-sm shadow-green-500/10">
        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        Message on WhatsApp
      </a>
      <?php else: ?>
      <button disabled class="w-full bg-gray-100 text-gray-400 font-bold text-xs py-3 rounded-xl cursor-not-allowed">
        WhatsApp Unavailable
      </button>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
