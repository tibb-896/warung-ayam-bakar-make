<?php
// =====================================================
// pages/faq.php
// Pertanyaan yang sering diajukan (dari tabel faqs).
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

$faqs = db()->query(
    'SELECT id, question, answer FROM faqs WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
)->fetchAll();

$pageTitle = 'FAQ';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-alt py-4">
    <div class="container">
        <h1 class="h3 mb-1">Pertanyaan yang Sering Diajukan</h1>
        <p class="text-muted mb-0">Jawaban singkat seputar pemesanan, pembayaran, dan pengiriman.</p>
    </div>
</section>

<div class="container py-4" style="max-width: 820px;">
    <?php if ($faqs): ?>
        <div class="accordion" id="faqList">
            <?php foreach ($faqs as $no => $faq): ?>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="faqHead<?= (int) $faq['id'] ?>">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#faqBody<?= (int) $faq['id'] ?>" aria-expanded="false"
                                aria-controls="faqBody<?= (int) $faq['id'] ?>">
                            <?= e($faq['question']) ?>
                        </button>
                    </h2>
                    <div id="faqBody<?= (int) $faq['id'] ?>" class="accordion-collapse collapse"
                         aria-labelledby="faqHead<?= (int) $faq['id'] ?>" data-bs-parent="#faqList">
                        <div class="accordion-body"><?= nl2br(e($faq['answer'])) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5 text-muted">
            <i class="fa-regular fa-circle-question fa-3x mb-3"></i>
            <p>Belum ada FAQ.</p>
        </div>
    <?php endif; ?>

    <p class="mt-4 mb-0">Pertanyaan Anda belum terjawab?
        <a href="<?= e(url('pages/contact.php')) ?>">Hubungi kami</a>.</p>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>