<?php
declare(strict_types=1);

$layoutMode = $layoutMode ?? 'dashboard';
$authUser = $authUser ?? null;
?>
<?php if ($layoutMode === 'dashboard' && $authUser): ?>
            </main>
            <footer class="bg-white border-top py-3 px-4 text-center text-muted small">
                &copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Built with Core PHP, MySQL &amp; Bootstrap 5.
            </footer>
        </div>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
