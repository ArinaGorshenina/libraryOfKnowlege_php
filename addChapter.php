<?php
if ($_SESSION['USER']) {
    if ($USER['role'] == 2) {


        $book_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

        $book_check = $PDO->prepare("SELECT id FROM books WHERE id = ? AND user_id = ?");
        $book_check->execute([$book_id, $user_id]);
        if (!$book_check->fetch()) {
            include('error404.php');
            exit;
        }

        // --- Переменные для формы и ошибок ---
        $chapter_name = '';
        $chapter_desc = '';
        $chapter_num = '';

        $errors = []; // Массив для ошибок

        // --- Обработка отправки формы ---
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_chapter'])) {
            $chapter_name = trim($_POST['chapter_name'] ?? '');
            $chapter_desc = trim($_POST['chapter_desc'] ?? '');
            $chapter_num = intval($_POST['chapter_num'] ?? 0);

     
                $exists = $PDO->prepare("SELECT id FROM chapter WHERE book_id = ? AND serial_number = ? AND id != ?");
                $exists->execute([$book_id, $chapter_num, 0]); // id = 0 — новая глава
                if ($exists->fetch()) {
                    $errors[] = "Глава с номером $chapter_num уже существует.";
                }
            

            $sections = $_POST['sections'] ?? [];
            $files = $_FILES['sections_files'] ?? [];

            // Проверка секций
            $serial_number = 1;
            $uploaded_files = [];

            if (!empty($files['name'])) {
                foreach ($files['name'] as $sectionId => $name) {
                    if ($name && $files['error'][$sectionId] === 0) {
                        $uploaded_files[$sectionId] = [
                            'name' => $name,
                            'tmp_name' => $files['tmp_name'][$sectionId],
                            'type' => $sections[$sectionId]['type'] ?? null
                        ];
                    }
                }
            }

            uasort($sections, function ($a, $b) {
                return ($a['serial_number'] ?? 0) <=> ($b['serial_number'] ?? 0);
            });

            foreach ($sections as $sectionId => $data) {
                $type = $data['type'] ?? 'Текст';

                if ($type === 'Текст') {
                    $text = trim($data['content'] ?? '');
                    if (empty($text)) {
                        $errors[] = "Текстовая секция №$serial_number пуста. Заполните её.";
                    }
                } elseif ($type === 'Код') {
                    $code = trim($data['content'] ?? '');
                    if (empty($code)) {
                        $errors[] = "Секция 'Код' №$serial_number пуста. Введите код.";
                    }
                } elseif ($type === 'Картинка' || $type === 'Видео') {
                    if (!isset($uploaded_files[$sectionId])) {
                        $errors[] = "Для секции '$type' не загружен файл.";
                    }
                } else {
                    $errors[] = "Неизвестный тип секции: $type";
                }
                $serial_number++;
            }

            // Если нет ошибок — сохраняем
            if (empty($errors)) {
                $imageDir = 'assets/images/';
                $videoDir = 'assets/videos/';
                if (!is_dir($imageDir)) mkdir($imageDir, 0777, true);
                if (!is_dir($videoDir)) mkdir($videoDir, 0777, true);

                // Добавляем главу
                $insert_chapter = $PDO->prepare("
                    INSERT INTO chapter (book_id, name, description, serial_number) 
                    VALUES (?, ?, ?, ?)
                ");
                $insert_chapter->execute([$book_id, $chapter_name, $chapter_desc, $chapter_num]);
                $chapter_id = $PDO->lastInsertId();

                $serial_number = 1;
                foreach ($sections as $sectionId => $data) {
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
                    }

                    $insert_section = $PDO->prepare("
                        INSERT INTO section (chapter_id, type, content, serial_number) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $insert_section->execute([$chapter_id, $type, $content, $serial_number]);
                    $serial_number++;
                }

                header("Location: ?page=productPage&id=$book_id");
                exit;
            }
        }
        $chapter_name = trim($_POST['chapter_name'] ?? '');
        $chapter_desc = trim($_POST['chapter_desc'] ?? '');
        $chapter_num = intval($_POST['chapter_num'] ?? 0);

        // Сохраняем секции для восстановления
        $restored_sections = [];
        if (isset($_POST['sections']) && is_array($_POST['sections'])) {
            $restored_sections = $_POST['sections'];
        }
?>

        <div class="add_chapter my100">
            <div class="container">
                <!-- Левая панель: миниатюры секций -->
                <div class="transfer"></div>

                <!-- Правая панель: редактор контента -->
                <div class="sections">
                    <!-- Вывод ошибок -->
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
                                        <p class="section_subbtn section_subbtn_active">Текст</p>
                                        <p class="section_subbtn">Видео</p>
                                        <p class="section_subbtn">Картинка</p>
                                        <p class="section_subbtn">Код</p>
                                    </div>
                                </div>
                                <div class="section_content">
                                    <textarea rows="10" placeholder="Ваш контент" class="input_background_sec"></textarea>
                                </div>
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
        let formChanged = false;

        const typeIcons = {
            'Текст': 'assets/images/addChapter/text.svg',
            'Видео': 'assets/images/addChapter/cam-recorder.png',
            'Картинка': 'assets/images/addChapter/camera.png',
            'Код': 'assets/images/addChapter/code.png'
        };

        function markAsChanged() {
            if (!formChanged) {
                formChanged = true;
                window.dispatchEvent(new Event('formChange'));
            }
        }

        // --- Функция создания секции ---
        function createSection(type = 'Текст', content = '', sectionId = null) {
            sectionCounter++;
            const id = sectionId || `section-${sectionCounter}`;

            const sectionClone = sectionTemplate.querySelector('.section').cloneNode(true);
            const section = sectionClone;
            section.dataset.id = id;

            section.querySelectorAll('.section_subbtn').forEach(btn => {
                btn.classList.toggle('section_subbtn_active', btn.textContent === type);
            });

            const contentArea = section.querySelector('.section_content');
            updateSectionContent(contentArea, type, id, content);

            section.querySelector('.delete-section').addEventListener('click', () => {
                section.remove();
                document.querySelector(`.transfer_card[data-id="${id}"]`)?.remove();
                updateTransferOrder();
                markAsChanged();
            });

            section.querySelectorAll('.section_subbtn').forEach(btn => {
                btn.addEventListener('click', function() {
                    section.querySelectorAll('.section_subbtn').forEach(b => b.classList.remove('section_subbtn_active'));
                    this.classList.add('section_subbtn_active');
                    const newType = this.textContent;
                    const currentContent = getCurrentContent(contentArea);
                    updateSectionContent(contentArea, newType, id, currentContent);
                    markAsChanged();

                    const card = document.querySelector(`.transfer_card[data-id="${id}"]`);
                    if (card) {
                        const img = card.querySelector('img');
                        img.src = typeIcons[newType];
                        img.alt = newType;
                    }
                });
            });

            formSections.insertBefore(section, formSections.querySelector('.add_chapter_btn'));
            markAsChanged();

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

        // --- Обновление контента ---
        function updateSectionContent(contentArea, type, sectionId, content = '') {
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
                if (type === 'Код') textarea.style.backgroundColor = '#f4f4f4';
                if (content) textarea.value = content;
                textarea.required = true;
                textarea.addEventListener('input', markAsChanged);
                contentArea.appendChild(textarea);
            } else {
                const input = document.createElement('input');
                input.type = 'file';
                input.name = `sections_files[${sectionId}]`;
                input.dataset.type = type;
                input.required = false; // Не требуем при редактировании
                input.addEventListener('change', markAsChanged);
                if (content) {
                    const hint = document.createElement('p');
                    hint.style.fontSize = '12px';
                    hint.style.color = '#666';
                    hint.textContent = 'Файл уже загружен.';
                    contentArea.appendChild(hint);
                }
                contentArea.appendChild(input);
            }
        }

        function getCurrentContent(contentArea) {
            const textarea = contentArea.querySelector('textarea');
            return textarea ? textarea.value : '';
        }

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
            markAsChanged();
        }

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

        addSectionBtn.addEventListener('click', () => {
            const activeBtn = document.querySelector('.section-template .section_subbtn_active');
            const type = activeBtn ? activeBtn.textContent : 'Текст';
            createSection(type);
        });

        ['chapter_name', 'chapter_desc', 'chapter_num'].forEach(name => {
            const input = formSections.querySelector(`input[name="${name}"]`);
            if (input) {
                input.addEventListener('input', markAsChanged);
            }
        });

        // --- ВОССТАНОВЛЕНИЕ СЕКЦИЙ ИЗ POST ---
        <?php if (!empty($restored_sections)): ?>
            <?php foreach ($restored_sections as $sectionId => $data): ?>
                createSection(
                    <?= json_encode($data['type'] ?? 'Текст') ?>,
                    <?= json_encode($data['content'] ?? '') ?>,
                    <?= json_encode($sectionId) ?>
                );
            <?php endforeach; ?>
        <?php else: ?>
            // Первая секция по умолчанию
            createSection('Текст');
        <?php endif; ?>

        // --- Перед отправкой формы — добавляем serial_number ---
        formSections.addEventListener('submit', function(e) {
            formChanged = false;

            // Убираем старые serial_number
            formSections.querySelectorAll('input[name*="[serial_number]"]').forEach(el => el.remove());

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

        // --- Предупреждение при выходе ---
        window.addEventListener('beforeunload', (e) => {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = 'У вас есть несохранённые изменения.';
            }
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