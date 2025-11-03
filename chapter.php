<?php
if ($_SESSION['USER'] ) {
?>

    <div class="chapter_book my100">
        <div class="container">
            <div class="chapter_book_content">
                <?php
                if (isset($_GET['id'])) {
                    $chapter_id = intval($_GET['id']);

                    // Получаем главу
                    $chapter_sql = "SELECT * FROM chapter WHERE id = ?";
                    $chapter_stmt = $PDO->prepare($chapter_sql);
                    $chapter_stmt->execute([$chapter_id]);
                    $chapter = $chapter_stmt->fetch();

                    if (!$chapter) {
                        echo '<p class="errorP">Глава не найдена.</p>';
                    } else {
                        // Получаем секции главы, упорядоченные по serial_number
                        $section_sql = "SELECT * FROM section WHERE chapter_id = ? ORDER BY serial_number";
                        $section_stmt = $PDO->prepare($section_sql);
                        $section_stmt->execute([$chapter_id]);
                        $sections = $section_stmt->fetchAll();

                ?>

                        <h2 id="chapter-title">
                            Глава <?= $chapter['serial_number'] ?>: <?= htmlspecialchars($chapter['name']) ?>
                        </h2>
                        <p id="chapter-desc"><?= htmlspecialchars($chapter['description']) ?></p>

                        <!-- Секции главы -->
                        <div class="chapter-sections">
                            <?php if (empty($sections)): ?>
                                <p>В этой главе пока нет контента.</p>
                            <?php else: ?>
                                <?php foreach ($sections as $section): ?>
                                    <?php
                                    $type = $section['type'];
                                    $content = htmlspecialchars($section['content']);
                                    ?>
                                    <section class="section">
                                        <?php if ($type === 'Текст'): ?>
                                            <p><?= nl2br($content) ?></p>
                                        <?php elseif ($type === 'Видео'): ?>
                                            <div class="video-wrapper">
                                                <video controls>
                                                    <source src="<?= $section['content'] ?>" type="video/mp4">
                                                    Ваш браузер не поддерживает видео.
                                                </video>
                                            </div>
                                        <?php elseif ($type === 'Картинка'): ?>
                                            <img src="<?= htmlspecialchars($section['content']) ?>"
                                                alt="Изображение: <?= $chapter['name'] ?>"
                                                class="section-image">
                                        <?php elseif ($type === 'Код'): ?>
                                            <p class="code"><?= nl2br($content) ?></p>
                                        <?php else: ?>
                                            <p><em>Неизвестный тип секции: <?= htmlspecialchars($type) ?></em></p>
                                        <?php endif; ?>
                                    </section>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    <?php
                    }

                    ?>
            </div>

            <div class="chapter_book_quest">
                <!-- Задания к главе -->
                <?
                    $task_sql = "SELECT * FROM task WHERE chapter_id = ?";
                    $task_stmt = $PDO->prepare($task_sql);
                    $task_stmt->execute([$chapter_id]);
                    $task = $task_stmt->fetch(); ?>


                <aside class="chapter-tasks">
                    <h3>Задания к главе</h3>
                    <? if (!$task) { ?>
                        <p class="errorP">В этой главе пока нет заданий.</p>
                    <? } else {
                    ?>
                        <ul>
                            <li>
                                <strong>Задание 1:</strong> Объясните разницу между <code>let</code> и <code>const</code>.
                            </li>
                            <li>
                                <strong>Задание 2:</strong> Напишите цикл, выводящий числа от 1 до 10.
                            </li>
                        </ul>
                        <form id="taskSubmissionForm">
                            <input type="hidden" name="chapter_id" value="<?= $chapter_id ?? '' ?>">
                            <div class="form-group">
                                <label for="solutionText">Ваш ответ</label>
                                <textarea id="solutionText" name="solution" rows="6" placeholder="Напишите ваш ответ..." required></textarea>
                            </div>
                            <div class="form-group">
                                <label for="solutionFile">Прикрепить файл (опционально)</label>
                                <input type="file" id="solutionFile" name="attachment">
                            </div>
                            <button type="submit" class="submit-btn">Отправить</button>
                        </form>
                    <? } ?>
                </aside>
            </div>
        </div>
    </div>

<?php  }
            } else {
                include('error404.php');
            }
?>