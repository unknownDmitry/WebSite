    </main>
    
    <footer>
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h5><i class="bi bi-trophy me-2"></i><?= SITE_NAME ?></h5>
                    <p class="small">Все виды спорта в одном месте. Следите за любимыми командами, смотрите трансляции и обсуждайте матчи с другими болельщиками.</p>
                    <div class="d-flex gap-2">
                        <a href="#" class="btn btn-outline-light btn-sm"><i class="bi bi-telegram"></i></a>
                        <a href="#" class="btn btn-outline-light btn-sm"><i class="bi bi-youtube"></i></a>
                        <a href="#" class="btn btn-outline-light btn-sm"><i class="bi bi-twitter-x"></i></a>
                    </div>
                </div>
                <div class="col-lg-2">
                    <h6>Навигация</h6>
                    <ul class="list-unstyled small">
                        <li class="mb-2"><a href="<?= SITE_URL ?>">Главная</a></li>
                        <li class="mb-2"><a href="<?= SITE_URL ?>/competitions.php">Турниры</a></li>
                        <li class="mb-2"><a href="<?= SITE_URL ?>/teams.php">Команды</a></li>
                        <li class="mb-2"><a href="<?= SITE_URL ?>/standings.php">Таблицы</a></li>
                    </ul>
                </div>
                <div class="col-lg-2">
                    <h6>Трансляции</h6>
                    <ul class="list-unstyled small">
                        <li class="mb-2"><a href="<?= SITE_URL ?>/broadcasts.php?status=live">Live</a></li>
                        <li class="mb-2"><a href="<?= SITE_URL ?>/broadcasts.php?status=upcoming">Предстоящие</a></li>
                        <li class="mb-2"><a href="<?= SITE_URL ?>/broadcasts.php?status=finished">Завершённые</a></li>
                    </ul>
                </div>
                <div class="col-lg-2">
                    <h6>Виды спорта</h6>
                    <ul class="list-unstyled small">
                        <li class="mb-2"><a href="<?= SITE_URL ?>/competitions.php?sport=Футбол">⚽ Футбол</a></li>
                        <li class="mb-2"><a href="<?= SITE_URL ?>/competitions.php?sport=Хоккей">🏒 Хоккей</a></li>
                        <li class="mb-2"><a href="<?= SITE_URL ?>/competitions.php?sport=Баскетбол">🏀 Баскетбол</a></li>
                        <li class="mb-2"><a href="<?= SITE_URL ?>/competitions.php?sport=Волейбол">🏐 Волейбол</a></li>
                    </ul>
                </div>
                <div class="col-lg-2">
                    <h6>Аккаунт</h6>
                    <ul class="list-unstyled small">
                        <?php if (isLoggedIn()): ?>
                        <li class="mb-2"><a href="<?= SITE_URL ?>/logout.php">Выход</a></li>
                        <?php else: ?>
                        <li class="mb-2"><a href="<?= SITE_URL ?>/login.php">Вход</a></li>
                        <li class="mb-2"><a href="<?= SITE_URL ?>/register.php">Регистрация</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <hr class="my-4" style="border-color: rgba(255,255,255,0.1);">
            <div class="text-center small">
                <p class="mb-0">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. Курсовой проект.</p>
            </div>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="<?= SITE_URL ?>/js/main.js"></script>
</body>
</html>
