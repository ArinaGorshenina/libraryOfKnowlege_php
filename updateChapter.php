<?php
if ($_SESSION['USER']) {
    if ($USER['role'] == 2) {

        $chapter_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

        // Проверка: существует ли глава и принадлежит ли автору
        $chapter_check = $PDO->prepare("
            SELECT ch.*, b.id AS book_id, b.user_id AS book_owner_id
            FROM chapter ch
            JOIN books b ON ch.book_id = b.id
            WHERE ch.id = ?
        ");
        $chapter_check->execute([$chapter_id]);
        $chapter = $chapter_check->fetch();

        if (!$chapter || $chapter['book_owner_id'] != $user_id) {
            include('error404.php');
            exit;
        }

        $book_id = $chapter['book_id'];

        // Загружаем секции из БД
        $sections_sql = "SELECT * FROM section WHERE chapter_id = ? ORDER BY serial_number";
        $stmt = $PDO->prepare($sections_sql);
        $stmt->execute([$chapter_id]);
        $original_sections = $stmt->fetchAll();

        // --- Переменные для формы ---
        $chapter_name = $chapter['name'];
        $chapter_desc = $chapter['description'];
        $chapter_num = $chapter['serial_number'];
        $errors = [];
        $restored_sections = [];

        // --- Обработка формы ---
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_chapter'])) {
            $PDO->beginTransaction();

                $chapter_name = trim($_POST['chapter_name'] ?? '');
                $chapter_desc = trim($_POST['chapter_desc'] ?? '');
                $chapter_num = intval($_POST['chapter_num'] ?? 0);

                $posted_sections = $_POST['sections'] ?? [];
                $files = $_FILES['sections_files'] ?? [];

         
              
                    $exists = $PDO->prepare("
                        SELECT id FROM chapter 
                        WHERE book_id = ? AND serial_number = ? AND id != ?
                    ");
                    $exists->execute([$book_id, $chapter_num, $chapter_id]);
                    if ($exists->fetch()) {
                        $errors[] = "Глава с номером $chapter_num уже существует.";
                    }
                

                // Валидация секций
                $uploaded_files = [];
                if (!empty($files['name'])) {
                    foreach ($files['name'] as $sectionId => $name) {
                        if ($name && $files['error'][$sectionId] === 0) {
                            $uploaded_files[$sectionId] = [
                                'name' => $name,
                                'tmp_name' => $files['tmp_name'][$sectionId],
                                'type' => $posted_sections[$sectionId]['type'] ?? null
                            ];
                        }
                    }
                }

                uasort($posted_sections, function ($a, $b) {
                    return ($a['serial_number'] ?? 0) <=> ($b['serial_number'] ?? 0);
                });

                $serial_number = 1;
                foreach ($posted_sections as $sectionId => $data) {
                    $type = $data['type'] ?? 'Текст';

                    if ($type === 'Текст') {
                        $text = trim($data['content'] ?? '');
                        if (empty($text)) {
                            $errors[] = "Текстовая секция №$serial_number пуста.";
                        }
                    } elseif ($type === 'Код') {
                        $code = trim($data['content'] ?? '');
                        if (empty($code)) {
                            $errors[] = "Секция 'Код' №$serial_number пуста.";
                        }
                    } elseif ($type === 'Картинка' || $type === 'Видео') {
                        if (!isset($uploaded_files[$sectionId])) {
                            $old_content = trim($data['content'] ?? '');
                            if (!$old_content || !file_exists($_SERVER['DOCUMENT_ROOT'] . '/' . $old_content)) {
                                $errors[] = "Для секции '$type' требуется файл.";
                            }
                        }
                    } else {
                        $errors[] = "Неизвестный тип секции: $type";
                    }
                    $serial_number++;
                }

                // Если есть ошибки — не сохраняем
                if (!empty($errors)) {
                    $PDO->rollback();
                } else {
                    // Обновляем главу
                    $update_chapter = $PDO->prepare("
                        UPDATE chapter 
                        SET name = ?, description = ?, serial_number = ? 
                        WHERE id = ?
                    ");
                    $update_chapter->execute([$chapter_name, $chapter_desc, $chapter_num, $chapter_id]);

                    // Удаляем старые секции
                    $delete_sections = $PDO->prepare("DELETE FROM section WHERE chapter_id = ?");
                    $delete_sections->execute([$chapter_id]);

                    // Папки
                    $imageDir = 'assets/images/';
                    $videoDir = 'assets/videos/';
                    if (!is_dir($imageDir)) mkdir($imageDir, 0777, true);
                    if (!is_dir($videoDir)) mkdir($videoDir, 0777, true);

                    $serial_number = 1;
                    foreach ($posted_sections as $sectionId => $data) {
                        $type = $data['type'] ?? 'Текст';
                        $content = '';

                        if ($type === 'Текст') {
                            $content = trim($data['content'] ?? '');
                        } elseif ($type === 'Код') {
                            $content = trim($data['content'] ?? '');
                        } elseif (($type === 'Картинка' || $type === 'Видео') && isset($uploaded_files[$sectionId])) {
                            $file = $uploaded_files[$sectionId];
                            $folder = $type === 'Картинка' ? $imageDir : $videoDir;
                            $path = $folder . time() . "_$serial_number" . '_' . basename($file['name']);
                            move_uploaded_file($file['tmp_name'], $path);
                            $content = $path;
                        } else {
                            $content = trim($data['content'] ?? '');
                        }

                        $insert_section = $PDO->prepare("
                            INSERT INTO section (chapter_id, type, content, serial_number) 
                            VALUES (?, ?, ?, ?)
                        ");
                        $insert_section->execute([$chapter_id, $type, $content, $serial_number]);
                        $serial_number++;
                    }

                    $PDO->commit();

                    header("Location: ?page=productPage&id=$book_id&success=chapter_updated");
                    exit;
                }

                // Сохраняем секции для восстановления
                $restored_sections = $posted_sections;

         
        }

        // Если нет POST-данных, используем оригинальные секции
        if (empty($restored_sections) && empty($_POST)) {
            foreach ($original_sections as $sec) {
                $restored_sections['loaded-' . $sec['id']] = [
                    'type' => $sec['type'],
                    'content' => $sec['content'],
                    'serial_number' => $sec['serial_number']
                ];
            }
        }
?>

        <div class="add_chapter my100">
            <div class="container">
                <!-- Левая панель: миниатюры секций -->
                <div class="transfer"></div>

                <!-- Правая панель: редактор контента -->
                <div class="sections">
                    <?php if (!empty($errors)): ?>
                        <div class="error-messages">
                            <strong style="font-size:15px">Ошибка!</strong>
                            <div style="margin: 10px 0; padding-left: 20px;">
                                <?php foreach ($errors as $error): ?>
                                    <p class="errorP"><?= htmlspecialchars($error) ?></p>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <form class="form_sections" id="chapterForm" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="save_chapter" value="1">

                        <!-- Поля главы -->
                        <input type="text" name="chapter_name" placeholder="Наименование главы"
                            class="input_background_sec" maxlength="30" required
                            value="<?= htmlspecialchars($chapter_name) ?>">

                        <input type="text" name="chapter_desc" placeholder="Описание главы"
                            class="input_background_sec" maxlength="50" required
                            value="<?= htmlspecialchars($chapter_desc) ?>">

                        <input type="number" name="chapter_num" placeholder="Номер главы"
                            class="input_background_sec" min="1" max="100" required
                            value="<?= htmlspecialchars($chapter_num) ?>">

                        <img src="assets/images/addChapter/plus.png" alt="add" class="add_sec" id="addSectionBtn">

                        <!-- Шаблон секции -->
                        <div class="section-template" style="display: none;">
                            <div class="section">
                                <div class="section_btns">
                                    <img src="assets/images/addChapter/bin.png" alt="del" class="delete-section">
                                    <div class="section_subbtns">
                                        <p class="section_subbtn">Текст</p>
                                        <p class="section_subbtn">Видео</p>
                                        <p class="section_subbtn">Картинка</p>
                                        <p class="section_subbtn">Код</p>
                                    </div>
                                </div>
                                <div class="section_content"></div>
                            </div>
                        </div>

                        <!-- Кнопка сохранения -->
                        <button type="submit" class="add_chapter_btn">Сохранить</button>
                    </form>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const transfer = document.querySelector('.transfer');
                const formSections = document.querySelector('#chapterForm');
                const addSectionBtn = document.getElementById('addSectionBtn');
                const sectionTemplate = document.querySelector('.section-template');

                let sectionCounter = 0;

                const typeIcons = {
                    'Текст': 'assets/images/addChapter/text.svg',
                    'Видео': 'assets/images/addChapter/cam-recorder.png',
                    'Картинка': 'assets/images/addChapter/camera.png',
                    'Код': 'assets/images/addChapter/code.png'
                };

                // Создание новой секции
                function createSection(type = 'Текст', content = '', sectionId = null, preview = null) {
                    sectionCounter++;
                    const id = sectionId || `section-${sectionCounter}`;

                    const sectionClone = sectionTemplate.querySelector('.section').cloneNode(true);
                    const section = sectionClone;
                    section.dataset.id = id;

                    // Активный тип
                    section.querySelectorAll('.section_subbtn').forEach(btn => {
                        const isActive = btn.textContent === type;
                        btn.classList.toggle('section_subbtn_active', isActive);
                    });

                    const contentArea = section.querySelector('.section_content');
                    updateSectionContent(contentArea, type, id, content, preview);

                    // Удаление
                    section.querySelector('.delete-section').addEventListener('click', () => {
                        section.remove();
                        document.querySelector(`.transfer_card[data-id="${id}"]`)?.remove();
                        updateTransferOrder();
                    });

                    // Переключение типа
                    section.querySelectorAll('.section_subbtn').forEach(btn => {
                        btn.addEventListener('click', function() {
                            section.querySelectorAll('.section_subbtn').forEach(b => b.classList.remove('section_subbtn_active'));
                            this.classList.add('section_subbtn_active');
                            const newType = this.textContent;
                            const currentContent = getCurrentContent(contentArea);
                            const currentPreview = currentContent || preview;
                            updateSectionContent(contentArea, newType, id, currentContent, currentPreview);

                            const card = document.querySelector(`.transfer_card[data-id="${id}"]`);
                            if (card) {
                                const img = card.querySelector('img');
                                img.src = typeIcons[newType];
                                img.alt = newType;
                            }
                        });
                    });

                    formSections.insertBefore(section, formSections.querySelector('.add_chapter_btn'));

                    // Карточка в transfer
                    const transferCard = document.createElement('div');
                    transferCard.classList.add('transfer_card');
                    transferCard.dataset.id = id;

                    const transferBox = document.createElement('div');
                    transferBox.classList.add('transfer_box');

                    const icon = document.createElement('img');
                    icon.src = typeIcons[type];
                    icon.alt = type;

                    const title = document.createElement('p');
                    title.classList.add('transfer_title');
                    title.textContent = `Секция ${sectionCounter}`;

                    transferBox.append(icon, title);
                    transferCard.append(transferBox);

                    const btnsDiv = document.createElement('div');
                    btnsDiv.classList.add('transfer_btns');

                    const upBtn = document.createElement('img');
                    upBtn.src = 'assets/images/addChapter/arr_up.svg';
                    upBtn.alt = 'arrow_up';
                    upBtn.classList.add('move-up');
                    upBtn.style.cursor = 'pointer';

                    const downBtn = document.createElement('img');
                    downBtn.src = 'assets/images/addChapter/arr_d.svg';
                    downBtn.alt = 'arrow_down';
                    downBtn.classList.add('move-down');
                    downBtn.style.cursor = 'pointer';

                    btnsDiv.append(upBtn, downBtn);
                    transferCard.append(btnsDiv);
                    transfer.appendChild(transferCard);

                    updateTransferOrder();
                    return section;
                }

                // Обновление контента секции
                function updateSectionContent(contentArea, type, sectionId, content = '', preview = null) {
                    contentArea.innerHTML = '';

                    const typeInput = document.createElement('input');
                    typeInput.type = 'hidden';
                    typeInput.name = `sections[${sectionId}][type]`;
                    typeInput.value = type;
                    contentArea.appendChild(typeInput);

                    if (type === 'Текст' || type === 'Код') {
                        const textarea = document.createElement('textarea');
                        textarea.name = `sections[${sectionId}][content]`;
                        textarea.rows = 10;
                        textarea.placeholder = type === 'Код' ? 'Введите код...' : 'Ваш контент';
                        textarea.classList.add('input_background_sec');
                        textarea.required = true;

                        if (type === 'Код') {
                            textarea.style.fontFamily = 'monospace';
                            textarea.style.backgroundColor = '#f4f4f4';
                            textarea.style.border = '1px solid #ccc';
                        }

                        if (content) textarea.value = content;
                        contentArea.appendChild(textarea);
                    } else {
                        // Для Картинка и Видео

                        // Скрытое поле с текущим путём (если файл не меняется)
                        if (preview) {
                            const hiddenInput = document.createElement('input');
                            hiddenInput.type = 'hidden';
                            hiddenInput.name = `sections[${sectionId}][content]`;
                            hiddenInput.value = preview;
                            contentArea.appendChild(hiddenInput);
                        }

                        // Файл для загрузки нового
                        const fileInput = document.createElement('input');
                        fileInput.type = 'file';
                        fileInput.name = `sections_files[${sectionId}]`;
                        fileInput.dataset.type = type;
                        fileInput.accept = type === 'Картинка' ? 'image/*' : 'video/*';
                        fileInput.onchange = function() {
                            // Если выбрали новый файл — удаляем старый путь
                            const hidden = contentArea.querySelector(`input[name="sections[${sectionId}][content]"]`);
                            if (hidden) hidden.remove();
                        };

                        contentArea.appendChild(fileInput);

                        // Превью
                        if (preview) {
                            const previewDiv = document.createElement('div');
                            previewDiv.style.marginTop = '10px';
                            previewDiv.style.fontSize = '12px';
                            previewDiv.style.color = '#666';

                            if (type === 'Картинка') {
                                const img = document.createElement('img');
                                img.src = preview;
                                img.style.maxWidth = '200px';
                                img.style.maxHeight = '150px';
                                img.style.borderRadius = '4px';
                                previewDiv.appendChild(img);
                            } else if (type === 'Видео') {
                                const video = document.createElement('video');
                                video.src = preview;
                                video.controls = true;
                                video.style.maxWidth = '200px';
                                video.style.maxHeight = '150px';
                                previewDiv.appendChild(video);
                            }

                            const hint = document.createElement('p');
                            hint.textContent = 'Текущий файл. Выберите новый, чтобы заменить.';
                            previewDiv.appendChild(hint);
                            contentArea.appendChild(previewDiv);
                        }
                    }
                }
                // Получить текущий контент (для сохранения при смене типа)
                function getCurrentContent(contentArea) {
                    const textarea = contentArea.querySelector('textarea');
                    return textarea ? textarea.value : '';
                }

                // Обновление порядка
                function updateTransferOrder() {
                    const transferCards = Array.from(transfer.children);
                    transferCards.forEach((card, index) => {
                        const title = card.querySelector('.transfer_title');
                        title.textContent = `Секция ${index + 1}`;
                    });

                    transferCards.forEach((card, index) => {
                        const sectionId = card.dataset.id;
                        const section = document.querySelector(`.section[data-id="${sectionId}"]`);
                        if (section) {
                            formSections.insertBefore(section, formSections.querySelector('.add_chapter_btn'));
                        }
                    });
                }

                // Перемещение
                transfer.addEventListener('click', (e) => {
                    const upBtn = e.target.closest('.move-up');
                    const downBtn = e.target.closest('.move-down');
                    const card = e.target.closest('.transfer_card');
                    if (!card) return;

                    const siblings = Array.from(transfer.children);
                    const index = siblings.indexOf(card);

                    if (upBtn && index > 0) {
                        transfer.insertBefore(card, siblings[index - 1]);
                        updateTransferOrder();
                    }
                    if (downBtn && index < siblings.length - 1) {
                        transfer.insertBefore(card, siblings[index + 2] || null);
                        updateTransferOrder();
                    }
                });

                // --- Флаг изменений формы ---
                let formChanged = false;

                function markAsChanged() {
                    formChanged = true;
                }

                // Отслеживаем изменения в полях главы
                document.querySelector('input[name="chapter_name"]').addEventListener('input', markAsChanged);
                document.querySelector('input[name="chapter_desc"]').addEventListener('input', markAsChanged);
                document.querySelector('input[name="chapter_num"]').addEventListener('input', markAsChanged);

                // Отслеживаем добавление/удаление/перемещение секций
                addSectionBtn.addEventListener('click', markAsChanged);

                transfer.addEventListener('click', function(e) {
                    if (e.target.classList.contains('move-up') || 
                        e.target.classList.contains('move-down') || 
                        e.target.classList.contains('delete-section')) {
                        markAsChanged();
                    }
                });

                // Смена типа секции
                document.addEventListener('click', function(e) {
                    if (e.target.classList.contains('section_subbtn')) {
                        markAsChanged();
                    }
                });

                // Ввод текста/кода
                document.addEventListener('input', function(e) {
                    if (e.target.tagName === 'TEXTAREA' && e.target.closest('.section_content')) {
                        markAsChanged();
                    }
                });

                // Выбор файла
                document.addEventListener('change', function(e) {
                    if (e.target.name && e.target.name.includes('sections_files')) {
                        markAsChanged();
                    }
                });

                // Сброс флага при сохранении
                formSections.addEventListener('submit', function() {
                    formChanged = false;
                });

                // --- Предупреждение при выходе ---
                window.addEventListener('beforeunload', (e) => {
                    if (formChanged) {
                        e.preventDefault();
                        e.returnValue = 'У вас есть несохранённые изменения.';
                        return e.returnValue;
                    }
                });

                // Добавить новую секцию
                addSectionBtn.addEventListener('click', () => {
                    const activeBtn = document.querySelector('.section-template .section_subbtn_active');
                    const type = activeBtn ? activeBtn.textContent : 'Текст';
                    createSection(type);
                });

                // --- Загрузка существующих секций ---
                // --- ВОССТАНОВЛЕНИЕ СЕКЦИЙ ---
                <?php if (!empty($restored_sections)): ?>
                    <?php foreach ($restored_sections as $sectionId => $data): ?>
                        createSection(
                            <?= json_encode($data['type'] ?? 'Текст') ?>,
                            <?= json_encode($data['content'] ?? '') ?>,
                            <?= json_encode($sectionId) ?>,
                            <?= json_encode($data['content'] ?? '') ?>
                        );
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php foreach ($original_sections as $sec): ?>
                        createSection(
                            <?= json_encode($sec['type']) ?>,
                            <?= json_encode($sec['content']) ?>,
                            <?= json_encode('loaded-' . $sec['id']) ?>,
                            <?= json_encode($sec['content']) ?>
                        );
                    <?php endforeach; ?>
                <?php endif; ?>

                // Перед отправкой — добавляем serial_number
                formSections.addEventListener('submit', function(e) {
                    const transferCards = document.querySelectorAll('.transfer_card');
                    transferCards.forEach((card, index) => {
                        const sectionId = card.dataset.id;
                        const hiddenSerial = document.createElement('input');
                        hiddenSerial.type = 'hidden';
                        hiddenSerial.name = `sections[${sectionId}][serial_number]`;
                        hiddenSerial.value = index + 1;
                        formSections.appendChild(hiddenSerial);
                    });
                });

            });
            
   
        </script>



<?php
    } else {
        include('error404.php');
    }
} else {
    include('error404.php');
}
?>