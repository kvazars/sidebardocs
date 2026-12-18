<template>
    <div class="test-creator">
        <div
            v-if="error"
            class="alert alert-danger alert-dismissible fade show mb-4"
            role="alert"
        >
            <i class="bi bi-exclamation-triangle"></i> {{ error }}
            <button
                type="button"
                class="btn-close"
                @click="error = ''"
            ></button>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">

            </h2>
            <div>
                <button
                    v-if="isEditing"
                    @click="cancelEdit"
                    class="btn btn-outline-secondary"
                >
                    <i class="bi bi-arrow-left"></i> Назад
                </button>
            </div>
        </div>
        <div
            v-if="loading"
            class="d-flex justify-content-center align-items-center py-5"
        >
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Загрузка...</span>
            </div>
        </div>
        <div v-else>
            <!-- Основная информация о тесте -->
            <div class="card mb-4">
                <div
                    class="card-header bg-primary text-white d-flex justify-content-between align-items-center"
                >
                    <h5 class="mb-0">Основная информация</h5>
                    <div class="d-flex align-items-center gap-2">
                        <button
                            v-if="!isEditing"
                            @click="showImportModal"
                            class="btn btn-success text-white"
                        >
                            <i class="bi bi-upload"></i> Импорт теста
                        </button>
                        <div v-if="isEditing" class="text-warning">
                            <i class="bi bi-info-circle"></i> Режим редактирования
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Название теста:</label>
                            <input
                                v-model="test.title"
                                type="text"
                                :class="[
                                    'form-control',
                                    { 'is-invalid': !test.title.trim() },
                                ]"
                                class="form-control"
                                placeholder="Введите название теста"
                            />
                            <div
                                v-if="!test.title.trim()"
                                class="invalid-feedback d-block"
                            >
                                Укажите название теста
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Краткая сводка:</label>
                            <div class="form-control bg-light d-flex align-items-center">
                                <span class="me-3">
                                    <i class="bi bi-clock me-1"></i>
                                    {{ test.timeLimit || 0 }} мин
                                </span>
                                <span>
                                    <i class="bi bi-question-circle me-1"></i>
                                    {{ test.questions.length }} вопросов
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Описание теста:</label>
                        <textarea
                            v-model="test.description"
                            class="form-control"
                            rows="3"
                            placeholder="Описание теста"
                        ></textarea>
                    </div>

                    <!-- Параметры прохождения -->
                    <div class="card mt-3">
                        <div class="card-header bg-secondary text-white">
                            <h6 class="mb-0">
                                <i class="bi bi-sliders"></i> Параметры
                                прохождения
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="border rounded p-3 h-100">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="bi bi-clock me-2 text-primary"></i>
                                            <strong>Ограничение по времени</strong>
                                        </div>
                                        <input
                                            v-model.number="test.timeLimit"
                                            type="number"
                                            class="form-control"
                                            min="1"
                                        />
                                        <div class="form-text">
                                            Укажите длительность теста в минутах.
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="border rounded p-3 h-100">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="bi bi-dice5 me-2 text-primary"></i>
                                            <strong>Выборка вопросов из банка</strong>
                                        </div>
                                        <input
                                            v-model.number="
                                                test.settings.randomQuestionCount
                                            "
                                            type="number"
                                            class="form-control"
                                            min="0"
                                            :max="Math.max(test.questions.length, 1)"
                                            placeholder="0"
                                        />
                                        <div class="form-text">
                                            <strong>0</strong> или пусто —
                                            использовать все вопросы. Сейчас в банке:
                                            {{ test.questions.length }}.
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="border rounded p-3">
                                        <div class="d-flex align-items-center mb-3">
                                            <i class="bi bi-calendar-range me-2 text-primary"></i>
                                            <strong>Доступность теста для прохождения</strong>
                                        </div>
                                        <div class="row g-3 align-items-end">
                                            <div class="col-md-4">
                                                <div class="form-check form-switch mb-0">
                                                    <input
                                                        :id="`test-available-${test.id || 'new'}`"
                                                        v-model="test.settings.isAvailable"
                                                        class="form-check-input"
                                                        type="checkbox"
                                                    />
                                                    <label
                                                        class="form-check-label"
                                                        :for="`test-available-${test.id || 'new'}`"
                                                    >
                                                        <strong>Разрешить прохождение</strong>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Доступен с:</label>
                                                <input
                                                    v-model="test.settings.availableFrom"
                                                    type="datetime-local"
                                                    class="form-control"
                                                />
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Доступен по:</label>
                                                <input
                                                    v-model="test.settings.availableTo"
                                                    type="datetime-local"
                                                    class="form-control"
                                                />
                                            </div>
                                        </div>
                                        <div class="form-text mt-2">
                                            Пустые даты — без ограничения по времени.
                                            Время указывается в часовом поясе сервера:
                                            <strong>{{ serverTimezone }}</strong>.
                                        </div>
                                        <div
                                            class="small mt-2"
                                            :class="
                                                currentTestAvailability.available
                                                    ? 'text-success'
                                                    : 'text-danger'
                                            "
                                        >
                                            <i
                                                class="bi"
                                                :class="
                                                    currentTestAvailability.available
                                                        ? 'bi-check-circle'
                                                        : 'bi-slash-circle'
                                                "
                                            ></i>
                                            {{
                                                currentTestAvailability.available
                                                    ? `Сейчас доступен (${currentAvailabilityWindow})`
                                                    : currentTestAvailability.message
                                            }}
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input
                                            v-model="
                                                test.settings.shuffleQuestions
                                            "
                                            class="form-check-input"
                                            type="checkbox"
                                        />
                                        <label class="form-check-label">
                                            <strong
                                                >Перемешивать вопросы</strong
                                            >
                                            <div class="form-text">
                                                Вопросы будут показываться в
                                                случайном порядке для каждого
                                                пользователя
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input
                                            v-model="
                                                test.settings.shuffleAnswers
                                            "
                                            class="form-check-input"
                                            type="checkbox"
                                        />
                                        <label class="form-check-label">
                                            <strong>Перемешивать ответы</strong>
                                            <div class="form-text">
                                                Варианты ответов будут
                                                показываться в случайном порядке
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input
                                            v-model="
                                                test.settings.showCorrectAnswersAfterFinish
                                            "
                                            class="form-check-input"
                                            type="checkbox"
                                        />
                                        <label class="form-check-label">
                                            <strong>
                                                Показывать правильные ответы после завершения
                                            </strong>
                                            <div class="form-text">
                                                После отправки теста пользователь увидит разбор
                                                вопросов и верные ответы.
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input
                                            v-model="test.settings.allowRetake"
                                            class="form-check-input"
                                            type="checkbox"
                                        />
                                        <label class="form-check-label">
                                            <strong>Разрешать повторное прохождение</strong>
                                            <div class="form-text">
                                                Если выключить, повторный запуск будет
                                                ограничен для уже завершённой попытки.
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input
                                            v-model="
                                                test.settings.allowQuestionNavigation
                                            "
                                            class="form-check-input"
                                            type="checkbox"
                                        />
                                        <label class="form-check-label">
                                            <strong>Разрешать переход к любому вопросу</strong>
                                            <div class="form-text">
                                                Если включено, пользователь сможет
                                                открывать любой вопрос по номеру.
                                                Если выключено, навигация будет только
                                                последовательной.
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="alert alert-light border mb-0">
                                        <div class="fw-semibold mb-1">
                                            Что сейчас включено
                                        </div>
                                        <div class="small text-muted">
                                            Вопросы:
                                            {{
                                                test.settings.shuffleQuestions
                                                    ? "перемешиваются"
                                                    : "в исходном порядке"
                                            }}, ответы:
                                            {{
                                                test.settings.shuffleAnswers
                                                    ? "перемешиваются"
                                                    : "в исходном порядке"
                                            }}, правильные ответы после завершения:
                                            {{
                                                test.settings
                                                    .showCorrectAnswersAfterFinish
                                                    ? "показываются"
                                                    : "скрыты"
                                            }}, повторное прохождение:
                                            {{
                                                test.settings.allowRetake
                                                    ? "разрешено"
                                                    : "запрещено"
                                            }}, переход между вопросами:
                                            {{
                                                test.settings.allowQuestionNavigation
                                                    ? "свободный"
                                                    : "только по порядку"
                                            }}.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Система оценивания -->
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">Система оценивания</h5>
                </div>
                <div class="card-body">
                    <div
                        v-for="(grade, index) in test.grading"
                        :key="index"
                        class="row mb-2 align-items-center"
                    >
                        <div class="col-md-3">
                            <input
                                v-model="grade.minScore"
                                type="number"
                                class="form-control"
                                placeholder="Мин. баллы"
                                min="0"
                            />
                        </div>
                        <div class="col-md-3">
                            <input
                                v-model="grade.max_score"
                                type="number"
                                class="form-control"
                                placeholder="Макс. баллы"
                                min="0"
                            />
                        </div>
                        <div class="col-md-4">
                            <input
                                v-model="grade.grade"
                                type="text"
                                class="form-control"
                                placeholder="Оценка"
                            />
                        </div>
                        <div class="col-md-2">
                            <button
                                @click="removeGradeLevel(index)"
                                class="btn btn-outline-danger btn-sm"
                                :disabled="test.grading.length <= 1"
                            >
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                    <button
                        @click="addGradeLevel"
                        class="btn btn-outline-primary btn-sm"
                    >
                        <i class="bi bi-plus-circle"></i> Добавить уровень
                        оценки
                    </button>
                </div>
            </div>

            <!-- Вопросы -->
            <div class="card mb-5">
                <div
                    class="card-header bg-success text-white d-flex justify-content-between align-items-center"
                >
                    <h5 class="mb-0">Вопросы теста</h5>
                    <span class="badge bg-light text-dark"
                        >{{ test.questions.length }} вопросов</span
                    >
                    <span
                        v-if="errorQuestionsCount > 0"
                        class="badge bg-danger"
                    >
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        {{ errorQuestionsCount }} ошибок
                    </span>
                </div>
                <div
                    v-if="errorQuestionsCount > 0"
                    class="alert alert-danger m-3 mb-0 py-2"
                >
                    <div class="d-flex align-items-center">
                        <i
                            class="bi bi-exclamation-triangle-fill fs-5 me-2"
                        ></i>
                        <div>
                            <strong>Обнаружены ошибки в вопросах:</strong>
                            <div class="mt-1">
                                <template
                                    v-for="item in questionsWithErrors"
                                    :key="item.index"
                                >
                                    <button
                                        type="button"
                                        class="badge bg-danger bg-opacity-25 text-danger border border-danger me-2 mb-1 error-jump-badge"
                                        @click="openQuestion(item.question.id)"
                                    >
                                        Вопрос {{ item.index + 1 }}: {{ item.error }}
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Статистика вопросов -->
                    <div class="row mb-3">
                        <div class="col-md-2">
                            <div class="card text-center">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-0">
                                        {{ formatScore(totalPoints) }}
                                    </h6>
                                    <small class="text-muted">Баллы</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card text-center">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-0">
                                        {{ questionTypes.single }}
                                    </h6>
                                    <small class="text-muted"
                                        >Одиночный выбор</small
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card text-center">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-0">
                                        {{ questionTypes.multiple }}
                                    </h6>
                                    <small class="text-muted"
                                        >Множественный выбор</small
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card text-center">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-0">
                                        {{ questionTypes.truefalse }}
                                    </h6>
                                    <small class="text-muted">Да/Нет</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card text-center">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-0">
                                        {{ questionTypes.text }}
                                    </h6>
                                    <small class="text-muted">Текст</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card text-center">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-0">
                                        {{ questionTypes.sorting }}
                                    </h6>
                                    <small class="text-muted"
                                        >Упорядочивание</small
                                    >
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        v-for="(question, qIndex) in test.questions"
                        :key="question.id"
                        :class="[
                            'question-card card mb-3',
                            {
                                'border border-danger': hasQuestionError(question),
                                'question-card-expanded':
                                    activeQuestionId === question.id,
                            },
                        ]"
                    >
                        <div
                            class="card-header question-card-header"
                        >
                            <button
                                type="button"
                                class="question-card-toggle"
                                @click="toggleQuestion(question.id)"
                            >
                                <div class="question-card-main">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <h6 class="mb-0">Вопрос {{ qIndex + 1 }}</h6>
                                        <span class="badge text-bg-light">
                                            {{ getQuestionTypeLabel(question.type) }}
                                        </span>
                                        <span class="badge text-bg-secondary">
                                            {{ formatScore(question.points) }}
                                            {{ getPointsLabel(question.points) }}
                                        </span>
                                        <span
                                            v-if="hasQuestionError(question)"
                                            class="badge text-bg-danger text-white"
                                        >
                                            Ошибка
                                        </span>
                                        <span
                                            v-else
                                            class="badge text-bg-success text-white"
                                        >
                                            Готов
                                        </span>
                                    </div>
                                    <div class="question-preview text-muted">
                                        {{ getQuestionPreview(question) }}
                                    </div>
                                </div>
                                <span class="question-card-chevron">
                                    <i
                                        class="bi"
                                        :class="
                                            activeQuestionId === question.id
                                                ? 'bi-chevron-up'
                                                : 'bi-chevron-down'
                                        "
                                    ></i>
                                </span>
                            </button>
                            <div class="question-actions">
                                <button
                                    v-if="qIndex > 0"
                                    @click="moveQuestionUp(qIndex)"
                                    class="btn btn-outline-secondary btn-sm me-1"
                                    title="Переместить вверх"
                                >
                                    <i class="bi bi-arrow-up"></i>
                                </button>
                                <button
                                    v-if="qIndex < test.questions.length - 1"
                                    @click="moveQuestionDown(qIndex)"
                                    class="btn btn-outline-secondary btn-sm me-1"
                                    title="Переместить вниз"
                                >
                                    <i class="bi bi-arrow-down"></i>
                                </button>
                                <button
                                    @click="duplicateQuestion(qIndex)"
                                    class="btn btn-outline-info btn-sm me-1"
                                    title="Дублировать вопрос"
                                >
                                    <i class="bi bi-copy"></i>
                                </button>
                                <button
                                    @click="removeQuestion(qIndex)"
                                    class="btn btn-outline-danger btn-sm"
                                    title="Удалить вопрос"
                                >
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                        <div
                            v-show="activeQuestionId === question.id"
                            class="card-body"
                        >
                            <div
                                v-if="validateQuestion(question)"
                                class="alert alert-danger py-2 mb-3"
                                role="alert"
                            >
                                <strong>Ошибка в вопросе:</strong>
                                {{ validateQuestion(question) }}
                            </div>

                            <!-- Текст вопроса -->
                            <div class="mb-3">
                                <label class="form-label">Текст вопроса:</label>
                                <textarea
                                    v-model="question.text"
                                    class="form-control"
                                    rows="2"
                                    placeholder="Введите текст вопроса"
                                ></textarea>
                            </div>

                            <!-- Изображение вопроса -->
                            <div class="mb-3">
                                <label class="form-label d-block mb-2"
                                    >Изображение к вопросу:</label
                                >

                                <div v-if="question.image" class="mb-3">
                                    <div
                                        class="image-preview-container position-relative d-inline-block"
                                    >
                                        <img
                                            :src="question.image"
                                            class="img-thumbnail"
                                            style="max-height: 200px"
                                        />
                                        <button
                                            @click="removeQuestionImage(qIndex)"
                                            class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1"
                                            type="button"
                                        >
                                            <i class="bi bi-x"></i>
                                        </button>
                                    </div>
                                </div>

                                <details class="compact-media-panel">
                                    <summary>
                                        {{
                                            question.image
                                                ? "Заменить изображение"
                                                : "Добавить изображение"
                                        }}
                                    </summary>
                                    <div class="input-group mt-2">
                                        <input
                                            type="file"
                                            @change="
                                                handleImageUpload($event, qIndex)
                                            "
                                            accept="image/*"
                                            class="form-control"
                                            :id="'imageUpload' + qIndex"
                                        />
                                    </div>
                                    <div class="form-text">
                                        Поддерживаемые форматы: JPG, PNG, GIF.
                                        Максимальный размер: 2MB
                                    </div>
                                </details>
                            </div>

                            <!-- Тип вопроса и баллы -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label"
                                        >Тип вопроса:</label
                                    >
                                    <select
                                        v-model="question.type"
                                        @change="resetQuestionAnswers(question)"
                                        class="form-select"
                                    >
                                        <option value="single">
                                            Одиночный выбор
                                        </option>
                                        <option value="multiple">
                                            Множественный выбор
                                        </option>
                                        <option value="truefalse">
                                            Да/Нет
                                        </option>
                                        <option value="text">
                                            Свободный ввод
                                        </option>
                                        <option value="matching">
                                            Сопоставление
                                        </option>
                                        <option value="sorting">
                                            Упорядочивание (ранжирование)
                                        </option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"
                                        >Баллы за вопрос:</label
                                    >
                                    <input
                                        v-model="question.points"
                                        type="number"
                                        class="form-control"
                                        min="1"
                                    />
                                </div>
                            </div>

                            <!-- Одиночный и множественный выбор -->
                            <div
                                v-if="
                                    ['single', 'multiple'].includes(
                                        question.type
                                    )
                                "
                                class="mb-3"
                            >
                                <label class="form-label"
                                    >Варианты ответов:</label
                                >
                                <div
                                    v-for="(option, oIndex) in question.options"
                                    :key="oIndex"
                                    class="option-item compact-option-item mb-2"
                                >
                                    <div class="input-group">
                                        <input
                                            v-model="option.text"
                                            type="text"
                                            class="form-control"
                                            placeholder="Текст варианта"
                                        />
                                        <span class="input-group-text">
                                            <input
                                                :checked="!!option.correct"
                                                :type="question.type === 'single' ? 'radio' : 'checkbox'"
                                                :name="'q' + qIndex"
                                                class="form-check-input"
                                                @change="
                                                    question.type === 'single'
                                                        ? setSingleCorrectAnswer(
                                                              qIndex,
                                                              oIndex
                                                          )
                                                        : (option.correct =
                                                              $event.target.checked)
                                                "
                                            />
                                        </span>
                                        <button
                                            @click="
                                                removeOption(qIndex, oIndex)
                                            "
                                            class="btn btn-outline-danger"
                                            :disabled="
                                                question.options.length <= 2
                                            "
                                        >
                                            <i class="bi bi-x"></i>
                                        </button>
                                    </div>

                                    <!-- Изображение для варианта ответа -->
                                    <div class="mt-2 ps-4">
                                        <div v-if="option.image" class="mb-2">
                                            <div
                                                class="image-preview-container position-relative d-inline-block"
                                            >
                                                <img
                                                    :src="option.image"
                                                    class="img-thumbnail"
                                                    style="max-height: 100px"
                                                />
                                                <button
                                                    @click="
                                                        removeOptionImage(
                                                            qIndex,
                                                            oIndex
                                                        )
                                                    "
                                                    class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1"
                                                    type="button"
                                                >
                                                    <i class="bi bi-x"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <details class="compact-media-panel compact-media-panel-inline">
                                            <summary>
                                                {{
                                                    option.image
                                                        ? "Заменить изображение варианта"
                                                        : "Добавить изображение к варианту"
                                                }}
                                            </summary>
                                            <div class="input-group input-group-sm mt-2">
                                                <input
                                                    type="file"
                                                    @change="
                                                        handleOptionImageUpload(
                                                            $event,
                                                            qIndex,
                                                            oIndex
                                                        )
                                                    "
                                                    accept="image/*"
                                                    class="form-control form-control-sm"
                                                />
                                            </div>
                                        </details>
                                    </div>
                                </div>
                                <button
                                    @click="addOption(qIndex)"
                                    class="btn btn-outline-primary btn-sm"
                                >
                                    <i class="bi bi-plus-circle"></i> Добавить
                                    вариант
                                </button>
                            </div>

                            <!-- Да/Нет -->
                            <div
                                v-if="question.type === 'truefalse'"
                                class="mb-3"
                            >
                                <label class="form-label"
                                    >Правильный ответ:</label
                                >
                                <div>
                                    <div class="form-check form-check-inline">
                                        <input
                                            v-model="question.options"
                                            type="radio"
                                            :id="`true-${question.id}`"
                                            value="true"
                                            class="form-check-input"
                                        />
                                        <label
                                            class="form-check-label"
                                            :for="`true-${question.id}`"
                                            >Да</label
                                        >
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input
                                            v-model="question.options"
                                            type="radio"
                                            value="false"
                                            :id="`false-${question.id}`"
                                            class="form-check-input"
                                        />
                                        <label
                                            class="form-check-label"
                                            :for="`false-${question.id}`"
                                            >Нет</label
                                        >
                                    </div>
                                </div>
                            </div>

                            <!-- Свободный ввод -->
                            <div v-if="question.type === 'text'" class="mb-3">
                                <label class="form-label"
                                    >Правильные ответы
                                    (регистронезависимые):</label
                                >
                                <div
                                    v-for="(answer, aIndex) in question.options"
                                    :key="aIndex"
                                    class="input-group mb-2"
                                >
                                    <input
                                        v-model="question.options[aIndex]"
                                        type="text"
                                        class="form-control"
                                        placeholder="Правильный ответ"
                                    />
                                    <button
                                        @click="
                                            removecorrect_answer(qIndex, aIndex)
                                        "
                                        class="btn btn-outline-danger"
                                        :disabled="question.options.length <= 1"
                                    >
                                        <i class="bi bi-x"></i>
                                    </button>
                                </div>
                                <button
                                    @click="addcorrect_answer(qIndex)"
                                    class="btn btn-outline-primary btn-sm"
                                >
                                    <i class="bi bi-plus-circle"></i> Добавить
                                    ответ
                                </button>
                            </div>

                            <!-- Сопоставление -->
                            <div
                                v-if="question.type === 'matching'"
                                class="mb-3"
                            >
                                <label class="form-label"
                                    >Пары для сопоставления:</label
                                >
                                <div
                                    v-for="(pair, pIndex) in question.options"
                                    :key="pIndex"
                                    class="matching-pair row mb-2 align-items-center"
                                >
                                    <div class="col-md-5">
                                        <input
                                            v-model="pair.left"
                                            type="text"
                                            class="form-control"
                                            placeholder="Левая часть"
                                        />

                                        <!-- Изображение для левой части -->
                                        <div class="mt-1">
                                            <div
                                                v-if="pair.leftImage"
                                                class="image-preview-container position-relative d-inline-block"
                                            >
                                                <img
                                                    :src="pair.leftImage"
                                                    class="img-thumbnail"
                                                    style="max-height: 80px"
                                                />
                                                <button
                                                    @click="
                                                        removeLeftImage(
                                                            qIndex,
                                                            pIndex
                                                        )
                                                    "
                                                    class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1"
                                                    type="button"
                                                >
                                                    <i class="bi bi-x"></i>
                                                </button>
                                            </div>
                                            <details class="compact-media-panel compact-media-panel-inline mt-2">
                                                <summary>
                                                    {{
                                                        pair.leftImage
                                                            ? "Заменить изображение слева"
                                                            : "Добавить изображение слева"
                                                    }}
                                                </summary>
                                                <input
                                                    type="file"
                                                    @change="
                                                        handleLeftImageUpload(
                                                            $event,
                                                            qIndex,
                                                            pIndex
                                                        )
                                                    "
                                                    accept="image/*"
                                                    class="form-control form-control-sm mt-2"
                                                />
                                            </details>
                                        </div>
                                    </div>

                                    <div class="col-md-1 text-center">
                                        <i class="bi bi-arrow-right"></i>
                                    </div>

                                    <div class="col-md-5">
                                        <input
                                            v-model="pair.right"
                                            type="text"
                                            class="form-control"
                                            placeholder="Правая часть"
                                        />
                                    </div>

                                    <div class="col-md-1">
                                        <button
                                            @click="
                                                removeMatchingPair(
                                                    qIndex,
                                                    pIndex
                                                )
                                            "
                                            class="btn btn-outline-danger btn-sm"
                                            :disabled="
                                                question.options.length <= 2
                                            "
                                        >
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <button
                                    @click="addMatchingPair(qIndex)"
                                    class="btn btn-outline-primary btn-sm"
                                >
                                    <i class="bi bi-plus-circle"></i> Добавить
                                    пару
                                </button>
                            </div>
                            <!-- В TestCreator.vue добавьте в шаблон -->

                            <!-- Упорядочивание (ранжирование) -->
                            <div
                                v-if="question.type === 'sorting'"
                                class="mb-3"
                            >
                                <label class="form-label"
                                    >Элементы для сортировки (перетащите для
                                    изменения порядка):</label
                                >

                                <div
                                    class="sorting-items-list"
                                    @dragover.prevent
                                    @drop="onSortingDrop($event, qIndex)"
                                >
                                    <div
                                        v-for="(
                                            item, iIndex
                                        ) in question.options"
                                        :key="item.id"
                                        class="sorting-item card mb-2"
                                        draggable="true"
                                        @dragstart="
                                            onSortingDragStart($event, iIndex)
                                        "
                                        @dragover.prevent
                                        :data-index="iIndex"
                                    >
                                        <div class="card-body p-3">
                                            <div
                                                class="d-flex align-items-center"
                                            >
                                                <div
                                                    class="drag-handle me-3 text-muted"
                                                    style="cursor: grab"
                                                >
                                                    <i
                                                        class="bi bi-grip-vertical fs-5"
                                                    ></i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="mb-2">
                                                        <label
                                                            class="form-label small mb-1"
                                                            >Текст элемента
                                                            {{
                                                                iIndex + 1
                                                            }}:</label
                                                        >
                                                        <div
                                                            class="input-group"
                                                        >
                                                            <input
                                                                v-model="
                                                                    item.text
                                                                "
                                                                type="text"
                                                                class="form-control"
                                                                placeholder="Введите текст элемента"
                                                            />
                                                            <button
                                                                @click="
                                                                    removeSortingItem(
                                                                        qIndex,
                                                                        iIndex
                                                                    )
                                                                "
                                                                class="btn btn-outline-danger btn-sm"
                                                                :disabled="
                                                                    question
                                                                        .options
                                                                        .length <=
                                                                    2
                                                                "
                                                                title="Удалить элемент"
                                                            >
                                                                <i
                                                                    class="bi bi-trash"
                                                                ></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="mt-2 text-muted small">
                                                <i
                                                    class="bi bi-info-circle"
                                                ></i>
                                                Правильная позиция:
                                                {{ iIndex + 1 }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <button
                                    @click="addSortingItem(qIndex)"
                                    class="btn btn-outline-primary btn-sm mt-2"
                                >
                                    <i class="bi bi-plus-circle"></i> Добавить
                                    элемент
                                </button>
                            </div>
                        </div>
                    </div>

                    <button @click="addQuestion" class="btn btn-primary w-100">
                        <i class="bi bi-plus-circle"></i> Добавить вопрос
                    </button>
                </div>
            </div>

            <!-- Действия -->
            <div
                class="fixed-bottom p-3 bg-white border-top shadow-lg d-flex justify-content-center gap-3"
            >
                <button
                    @click="saveTest"
                    :disabled="!isTestValid"
                    class="btn btn-success btn-lg text-white px-5"
                    :class="{ 'opacity-50': !isTestValid }"
                >
                    <i class="bi bi-check-circle"></i>
                    {{ isEditing ? "Обновить тест" : "Сохранить тест" }}
                </button>
                <div
                    v-if="testValidationErrors.length > 0"
                    class="text-danger align-self-center small"
                >
                    {{ testValidationErrors.join(" • ") }}
                </div>

                <!-- Опционально можно добавить кнопку отмены -->
                <button
                    v-if="isEditing"
                    @click="cancelEdit"
                    class="btn btn-outline-secondary btn-lg"
                >
                    <i class="bi bi-x-circle"></i> Отмена
                </button>
            </div>
        </div>

        <!-- Модальное окно импорта -->
        <div class="modal fade" id="importModalCreator" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="bi bi-upload"></i> Импорт теста
                        </h5>
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                        ></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label"
                                >Выберите JSON файл теста:</label
                            >
                            <input
                                type="file"
                                ref="fileInputCreator"
                                @change="handleFileSelect"
                                accept=".json,application/json"
                                class="form-control"
                            />
                            <div class="form-text">
                                Выберите файл теста в формате JSON, который был
                                экспортирован из системы
                            </div>
                        </div>

                        <!-- Предпросмотр теста -->
                        <div v-if="importPreview" class="import-preview card">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">Предпросмотр теста</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-2">
                                    <strong>Название:</strong>
                                    {{ importPreview.title }}
                                </div>
                                <div class="mb-2">
                                    <strong>Описание:</strong>
                                    {{
                                        importPreview.description ||
                                        "Не указано"
                                    }}
                                </div>
                                <div class="mb-2">
                                    <strong>Вопросов:</strong>
                                    {{ importPreview.questions?.length || 0 }}
                                </div>
                                <div class="mb-2">
                                    <strong>Время:</strong>
                                    {{ importPreview.timeLimit }} минут
                                </div>
                            </div>
                        </div>

                        <!-- Ошибки валидации -->
                        <div
                            v-if="importErrors.length > 0"
                            class="alert alert-danger mt-3"
                        >
                            <h6 class="alert-heading">Ошибки в файле теста:</h6>
                            <ul class="mb-0">
                                <li v-for="error in importErrors" :key="error">
                                    {{ error }}
                                </li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                        >
                            Отмена
                        </button>
                        <button
                            type="button"
                            class="btn btn-primary"
                            @click="importTestInCreator"
                            :disabled="
                                !importPreview || importErrors.length > 0
                            "
                        >
                            <i class="bi bi-check-circle"></i> Импортировать
                            тест
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import bootstrap from "bootstrap/dist/js/bootstrap.bundle.min.js";
import { confirmAction } from "../utils/uiHelpers";
import {
    getAvailabilityWindowText,
    getTestAvailability,
    normalizeAvailabilityDateTime,
} from "../utils/testAvailability";
export default {
    name: "TestCreator",
    emits: ["error"],
    props: ["editTestId", "datasend", "showToast", "changeCurrentView"],

    data() {
        return {
            test: {
                id: null,
                title: "",
                description: "",
                timeLimit: 30,
                settings: {
                    shuffleQuestions: false,
                    shuffleAnswers: false,
                    showCorrectAnswersAfterFinish: false,
                    allowRetake: true,
                    allowQuestionNavigation: true,
                    randomQuestionCount: 0,
                    isAvailable: true,
                    availableFrom: "",
                    availableTo: "",
                },
                grading: [
                    {
                        minScore: 0,
                        max_score: 59,
                        grade: "Неудовлетворительно",
                    },
                    { minScore: 60, max_score: 74, grade: "Удовлетворительно" },
                    { minScore: 75, max_score: 89, grade: "Хорошо" },
                    { minScore: 90, max_score: 100, grade: "Отлично" },
                ],
                questions: [],
            },

            isEditing: false,
            importPreview: null,
            importErrors: [],
            selectedFile: null,
            loading: false,
            error: "",
            activeQuestionId: null,
            serverTimezone: "UTC",
            serverTimeOffsetMs: 0,
            serverNowMs: Date.now(),
            serverTimeTimer: null,
        };
    },
    computed: {
        isTestValid() {
            return this.testValidationErrors.length === 0;
        },
        testValidationErrors() {
            const errors = [];

            if (!this.test.title.trim()) {
                errors.push("не указано название теста");
            }

            if (this.test.questions.length === 0) {
                errors.push("не добавлено ни одного вопроса");
            }

            if (
                this.test.questions.length > 0 &&
                this.test.questions.some((q) => this.validateQuestion(q) !== null)
            ) {
                errors.push("в вопросах есть ошибки");
            }

            const availableFrom = normalizeAvailabilityDateTime(
                this.test.settings?.availableFrom
            );
            const availableTo = normalizeAvailabilityDateTime(
                this.test.settings?.availableTo
            );
            if (availableFrom && availableTo && availableFrom > availableTo) {
                errors.push(
                    "дата окончания доступности раньше даты начала"
                );
            }

            return errors;
        },
        currentTestAvailability() {
            return getTestAvailability(
                this.test.settings,
                this.serverNowMs,
                this.serverTimezone
            );
        },
        currentAvailabilityWindow() {
            return getAvailabilityWindowText(this.test.settings);
        },
        totalPoints() {
            return this.test.questions.reduce(
                (sum, q) => sum + (Number(q.points) || 0),
                0
            );
        },
        questionTypes() {
            const types = {
                single: 0,
                multiple: 0,
                sorting: 0,
                truefalse: 0,
                text: 0,
                matching: 0,
            };

            this.test.questions.forEach((q) => {
                if (q.type === "single") types.single++;
                else if (q.type === "multiple") types.multiple++;
                else if (q.type === "sorting") types.sorting++;
                else if (q.type === "matching") types.matching++;
                else if (q.type === "truefalse") types.truefalse++;
                else if (q.type === "text") types.text++;
            });

            return types;
        },

        errorQuestionsCount() {
            return this.test.questions.filter((q) => this.hasQuestionError(q))
                .length;
        },

        // Список вопросов с ошибками
        questionsWithErrors() {
            return this.test.questions
                .map((q, index) => ({
                    index: index,
                    question: q,
                    error: this.validateQuestion(q),
                }))
                .filter((item) => item.error !== null);
        },
    },
    watch: {
        editTestId: {
            immediate: true,
            handler(newVal) {
                if (newVal) {
                    this.loadTestForEditing(newVal);
                } else {
                    this.isEditing = false;
                    this.resetTest();
                }
            },
        },
    },
    created() {
        this.loadServerTimeSettings();
        this.serverTimeTimer = setInterval(() => {
            this.serverNowMs = Date.now() + this.serverTimeOffsetMs;
        }, 30000);
    },
    beforeUnmount() {
        if (this.serverTimeTimer) {
            clearInterval(this.serverTimeTimer);
            this.serverTimeTimer = null;
        }
    },
    methods: {
        async loadServerTimeSettings() {
            try {
                const response = await this.datasend(
                    "server-settings",
                    "GET"
                );
                if (response?.timezone) {
                    this.serverTimezone = response.timezone;
                }
                if (response?.now) {
                    this.serverTimeOffsetMs =
                        Date.parse(response.now) - Date.now();
                }
            } catch (error) {
                this.serverTimezone = this.test?.server_timezone || "UTC";
            }
            this.serverNowMs = Date.now() + this.serverTimeOffsetMs;
        },
        getQuestionTypeLabel(type) {
            const labels = {
                single: "Одиночный выбор",
                multiple: "Множественный выбор",
                truefalse: "Да/Нет",
                text: "Свободный ввод",
                matching: "Сопоставление",
                sorting: "Упорядочивание",
            };
            return labels[type] || type;
        },

        getQuestionPreview(question) {
            if (question.text && question.text.trim()) {
                const preview = question.text.trim().replace(/\s+/g, " ");
                return preview.length > 110
                    ? `${preview.slice(0, 110)}...`
                    : preview;
            }

            if (["single", "multiple"].includes(question.type)) {
                return "Заполните текст вопроса и варианты ответов";
            }

            if (question.type === "matching") {
                return "Заполните пары для сопоставления";
            }

            if (question.type === "sorting") {
                return "Добавьте элементы для правильного порядка";
            }

            if (question.type === "text") {
                return "Заполните текст вопроса и правильные ответы";
            }

            return "Заполните вопрос";
        },

        getPointsLabel(points) {
            const value = Math.abs(Number(points)) || 0;
            const mod10 = value % 10;
            const mod100 = value % 100;

            if (mod10 === 1 && mod100 !== 11) {
                return "балл";
            }

            if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) {
                return "балла";
            }

            return "баллов";
        },

        formatScore(value) {
            const numericValue = Number(value || 0);
            if (!Number.isFinite(numericValue)) {
                return "0";
            }

            return String(Number(numericValue.toFixed(10)));
        },

        toggleQuestion(questionId) {
            this.activeQuestionId =
                this.activeQuestionId === questionId ? null : questionId;
        },

        openQuestion(questionId) {
            this.activeQuestionId = questionId;
        },

        async loadTestForEditing(testId) {
            this.loading = true;
            this.error = "";

            try {
                const response = await this.datasend("tests/" + testId, "GET");
                const testToEdit = response.data;
                this.test = JSON.parse(JSON.stringify(testToEdit));
                this.isEditing = true;

                if (testToEdit.server_timezone) {
                    this.serverTimezone = testToEdit.server_timezone;
                }
                if (testToEdit.server_now) {
                    this.serverTimeOffsetMs =
                        Date.parse(testToEdit.server_now) - Date.now();
                    this.serverNowMs = Date.now() + this.serverTimeOffsetMs;
                }

                this.normalizeTestData(this.test);

                this.test.questions.forEach((question, index) => {
                    if (!question.id) {
                        question.id = Date.now() + index;
                    }
                });
                this.activeQuestionId = this.test.questions[0]?.id ?? null;
            } catch (error) {
                this.error = error.message;
            } finally {
                this.loading = false;
            }
        },

        moveQuestionUp(index) {
            if (index > 0) {
                const questions = [...this.test.questions];
                const temp = questions[index];
                questions[index] = questions[index - 1];
                questions[index - 1] = temp;
                this.test.questions = questions;
            }
        },

        moveQuestionDown(index) {
            if (index < this.test.questions.length - 1) {
                const questions = [...this.test.questions];
                const temp = questions[index];
                questions[index] = questions[index + 1];
                questions[index + 1] = temp;
                this.test.questions = questions;
            }
        },

        duplicateQuestion(index) {
            const originalQuestion = this.test.questions[index];
            const duplicatedQuestion = JSON.parse(
                JSON.stringify(originalQuestion)
            );

            // Генерируем новый ID и обновляем текст
            duplicatedQuestion.id = Date.now() + Math.random();
            delete duplicatedQuestion.stable_key;
            duplicatedQuestion.text = `${duplicatedQuestion.text} (копия)`;

            // Вставляем после оригинального вопроса
            this.test.questions.splice(index + 1, 0, duplicatedQuestion);
            this.openQuestion(duplicatedQuestion.id);
        },

        validateQuestion(question) {
            // Проверка текста вопроса
            if (!question.text || question.text.trim() === "") {
                return "Не заполнен текст вопроса";
            }

            // Проверка в зависимости от типа вопроса
            switch (question.type) {
                case "single":
                    if (!question.options || question.options.length < 2) {
                        return "Должно быть не менее 2 вариантов ответа";
                    }

                    // Проверяем заполненность всех вариантов
                    for (let i = 0; i < question.options.length; i++) {
                        if (
                            !question.options[i].text ||
                            question.options[i].text.trim() === ""
                        ) {
                            if (question.options[i].image === null) {
                                return `Вариант ответа ${i + 1} не заполнен`;
                            }
                        }
                    }

                    if (!question.options.some((opt) => opt.correct)) {
                        return "Не выбран правильный ответ";
                    }

                    // Проверяем что выбран только один ответ для single
                    const correctCount = question.options.filter(
                        (opt) => opt.correct
                    ).length;
                    if (correctCount > 1) {
                        return "Для одиночного выбора должен быть выбран только один вариант";
                    }
                    break;

                case "multiple":
                    if (!question.options || question.options.length < 2) {
                        return "Должно быть не менее 2 вариантов ответа";
                    }

                    // Проверяем заполненность всех вариантов
                    for (let i = 0; i < question.options.length; i++) {
                        if (
                            !question.options[i].text ||
                            question.options[i].text.trim() === ""
                        ) {
                            if (question.options[i].image === null) {
                                return `Вариант ответа ${i + 1} не заполнен`;
                            }
                        }
                    }

                    if (!question.options.some((opt) => opt.correct)) {
                        return "Не выбраны правильные ответы";
                    }
                    break;

                case "truefalse":
                    if (
                        question.options === undefined ||
                        question.options === null
                    ) {
                        return "Не выбран правильный ответ";
                    }
                    break;
                case "sorting":
                    if (!question.options || question.options.length < 2) {
                        return "Должно быть не менее 2 элементов для сортировки";
                    }
                    // Проверяем заполненность всех элементов
                    for (let i = 0; i < question.options.length; i++) {
                        const item = question.options[i];
                        if (!item.text || item.text.trim() === "") {
                            if (!item.image) {
                                return `Элемент ${
                                    i + 1
                                } не заполнен (нужен текст или изображение)`;
                            }
                        }
                    }

                    break;
                case "text":
                    if (!question.options || question.options.length === 0) {
                        return "Не указаны правильные ответы";
                    }

                    // Проверяем каждый правильный ответ
                    for (let i = 0; i < question.options.length; i++) {
                        if (
                            !question.options[i] ||
                            question.options[i].trim() === ""
                        ) {
                            return `Правильный ответ ${i + 1} не заполнен`;
                        }
                    }
                    break;

                case "matching":
                    if (!question.options || question.options.length < 2) {
                        return "Должно быть не менее 2 пар для сопоставления";
                    }

                    // Проверяем каждую пару
                    for (let i = 0; i < question.options.length; i++) {
                        const pair = question.options[i];

                        const leftEmpty =
                            !(pair.left || "").trim() && !pair.leftImage;
                        const rightEmpty = !pair.right.trim();

                        if (leftEmpty && rightEmpty) {
                            return `Пара ${i + 1} не заполнена`;
                        } else if (leftEmpty) {
                            return `Левая часть пары ${i + 1} не заполнена`;
                        } else if (rightEmpty) {
                            return `Правая часть пары ${i + 1} не заполнена`;
                        }
                    }
                    break;
            }

            return null; // Ошибок нет, валидация пройдена
        },

        // Новый метод для проверки, есть ли ошибка в вопросе
        hasQuestionError(question) {
            return this.validateQuestion(question) !== null;
        },

        resetQuestionAnswers(question) {
            // Сохраняем ID и основные поля
            const id = question.id;
            const text = question.text;
            const points = question.points;
            const image = question.image;

            // Полностью пересоздаем объект вопроса в зависимости от типа
            const newQuestion = {
                id: id,
                text: text || "",
                type: question.type,
                points: points || 1,
                image: image || null,
            };

            switch (question.type) {
                case "single":
                case "multiple":
                    newQuestion.options = [
                        { text: "", correct: false },
                        { text: "", correct: false },
                    ];
                    break;
                case "truefalse":
                    newQuestion.options = undefined;
                    break;
                case "text":
                    newQuestion.options = [""];
                    break;
                case "sorting":
                    newQuestion.options = [
                        {
                            id: this.generateId(),
                            text: "",
                            image: null,
                            correctPosition: 0,
                        },
                        {
                            id: this.generateId(),
                            text: "",
                            image: null,
                            correctPosition: 1,
                        },
                    ];
                    break;
                case "matching":
                    newQuestion.options = [
                        {
                            left: "",
                            right: "",
                            leftImage: null,
                        },
                        {
                            left: "",
                            right: "",
                            leftImage: null,
                        },
                    ];
                    break;
            }

            // Заменяем вопрос в массиве
            const index = this.test.questions.findIndex(
                (q) => q.id === question.id
            );
            if (index !== -1) {
                this.test.questions.splice(index, 1, newQuestion);
                this.openQuestion(newQuestion.id);
            }
        },
        generateId() {
            return Date.now() + Math.floor(Math.random() * 1000);
        },
        addQuestion() {
            const newQuestion = {
                id: Date.now() + Math.random(),
                text: "",
                type: "single",
                points: 1,
                image: null,
                options: [
                    { text: "", correct: false },
                    { text: "", correct: false },
                ],
            };

            this.test.questions.push(newQuestion);
            this.openQuestion(newQuestion.id);
        },

        async removeQuestion(index) {
            if (await confirmAction("Вы уверены, что хотите удалить этот вопрос?")) {
                const removedId = this.test.questions[index]?.id;
                this.test.questions.splice(index, 1);
                if (this.activeQuestionId === removedId) {
                    this.activeQuestionId =
                        this.test.questions[index]?.id ??
                        this.test.questions[index - 1]?.id ??
                        null;
                }
            }
        },

        addOption(qIndex) {
            this.test.questions[qIndex].options.push({
                text: "",
                correct: false,
            });
        },

        removeOption(qIndex, oIndex) {
            this.test.questions[qIndex].options.splice(oIndex, 1);
        },

        setSingleCorrectAnswer(qIndex, selectedOptionIndex) {
            const question = this.test.questions[qIndex];
            if (!question?.options) {
                return;
            }

            question.options.forEach((option, index) => {
                option.correct = index === selectedOptionIndex;
            });
        },

        addcorrect_answer(qIndex) {
            const question = this.test.questions[qIndex];
            if (!question.options) {
                question.options = [""];
            }
            question.options.push("");
        },

        removecorrect_answer(qIndex, aIndex) {
            const question = this.test.questions[qIndex];
            if (question.options && question.options.length > 1) {
                question.options.splice(aIndex, 1);
            }
        },

        addMatchingPair(qIndex) {
            this.test.questions[qIndex].options.push({
                left: "",
                right: "",
                leftImage: null,
            });
        },

        removeMatchingPair(qIndex, pIndex) {
            this.test.questions[qIndex].options.splice(pIndex, 1);
        },

        addGradeLevel() {
            this.test.grading.push({ minScore: 0, max_score: 0, grade: "" });
        },

        removeGradeLevel(index) {
            this.test.grading.splice(index, 1);
        },

        async handleImageUpload(event, qIndex) {
            const file = event.target.files[0];
            if (file && this.validateImageFile(file)) {
                const base64 = await this.fileToBase64(file);
                this.test.questions[qIndex].image = base64;
            }
            event.target.value = "";
        },

        async handleOptionImageUpload(event, qIndex, oIndex) {
            const file = event.target.files[0];
            if (file && this.validateImageFile(file)) {
                const base64 = await this.fileToBase64(file);
                this.test.questions[qIndex].options[oIndex].image = base64;
            }
            event.target.value = "";
        },

        async handleLeftImageUpload(event, qIndex, pIndex) {
            const file = event.target.files[0];
            if (file && this.validateImageFile(file)) {
                const base64 = await this.fileToBase64(file);
                this.test.questions[qIndex].options[pIndex].leftImage = base64;
            }
            event.target.value = "";
        },
        onSortingDragStart(event, index) {
            event.dataTransfer.setData("text/plain", index.toString());
            event.currentTarget.classList.add("dragging");
        },

        onSortingDrop(event, qIndex) {
            event.preventDefault();
            const fromIndex = parseInt(
                event.dataTransfer.getData("text/plain")
            );
            const toElement = event.target.closest(".sorting-item");

            if (toElement) {
                const toIndex = parseInt(toElement.dataset.index);

                if (fromIndex !== toIndex && !isNaN(toIndex)) {
                    const question = this.test.questions[qIndex];
                    const items = [...question.options];
                    const [movedItem] = items.splice(fromIndex, 1);
                    items.splice(toIndex, 0, movedItem);

                    question.options = items;
                    this.updateCorrectOrder(qIndex);
                }
            }

            // Убираем класс dragging
            document
                .querySelectorAll(".sorting-item.dragging")
                .forEach((el) => {
                    el.classList.remove("dragging");
                });
        },

        removeQuestionImage(qIndex) {
            this.test.questions[qIndex].image = null;
        },

        removeOptionImage(qIndex, oIndex) {
            this.test.questions[qIndex].options[oIndex].image = null;
        },

        removeLeftImage(qIndex, pIndex) {
            this.test.questions[qIndex].options[pIndex].leftImage = null;
        },

        validateImageFile(file) {
            const validTypes = [
                "image/jpeg",
                "image/jpg",
                "image/png",
                "image/gif",
            ];
            const maxSize = 2 * 1024 * 1024; // 2MB

            if (!validTypes.includes(file.type)) {
                this.showToast(
                    "Пожалуйста, выберите файл в формате JPG, PNG или GIF",
                    "warning"
                );
                return false;
            }

            if (file.size > maxSize) {
                this.showToast(
                    "Размер файла не должен превышать 2MB",
                    "warning"
                );
                return false;
            }

            return true;
        },

        fileToBase64(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.readAsDataURL(file);
                reader.onload = () => resolve(reader.result);
                reader.onerror = (error) => reject(error);
            });
        },

        addSortingItem(qIndex) {
            const newId = this.generateId();
            const newItem = {
                id: newId,
                text: "",
                image: null,
                correctPosition: this.test.questions[qIndex].options.length,
            };

            this.test.questions[qIndex].options.push(newItem);
            this.updateCorrectOrder(qIndex);
        },

        removeSortingItem(qIndex, iIndex) {
            if (this.test.questions[qIndex].options.length > 2) {
                this.test.questions[qIndex].options.splice(iIndex, 1);
                this.updateCorrectOrder(qIndex);
            }
        },

        async handleSortingItemImageUpload(event, qIndex, iIndex) {
            const file = event.target.files[0];
            if (file && this.validateImageFile(file)) {
                const base64 = await this.fileToBase64(file);
                this.test.questions[qIndex].options[iIndex].image = base64;
                this.$forceUpdate(); // Принудительное обновление для отображения изображения
            }
            event.target.value = "";
        },

        updateCorrectOrder(qIndex) {
            const question = this.test.questions[qIndex];
            // Правильный порядок - это текущий порядок элементов в массиве
            question.correctOrder = question.options.map((_, index) => index);

            // Обновляем correctPosition для каждого элемента
            question.options.forEach((item, index) => {
                item.correctPosition = index;
            });
        },

        async saveTest() {
            this.loading = true;
            this.error = "";

            try {
                if (this.test.settings) {
                    let r = parseInt(this.test.settings.randomQuestionCount, 10);
                    if (isNaN(r) || r < 0) {
                        r = 0;
                    }
                    this.test.settings.randomQuestionCount = Math.min(
                        r,
                        this.test.questions.length
                    );
                }
                if (this.isEditing) {
                    this.test.id = this.editTestId;

                    const response = await this.datasend(
                        `tests/${this.test.id}`,
                        "PUT",
                        this.test
                    );
                    this.resetTest();
                    this.changeCurrentView();
                    this.showToast(response.message, "success");
                } else {
                    const testToSend = { ...this.test };
                    testToSend.tree_id = this.$route.params.id;
                    delete testToSend.id;

                    const response = await this.datasend(
                        `tests`,
                        "POST",
                        testToSend
                    );
                    this.resetTest();
                    this.changeCurrentView();
                    this.showToast(response.message, "success");
                }
            } catch (error) {
                this.error =
                    error?.message || "Ошибка при сохранении теста";
                this.$emit("error", error.message);
                this.showToast(this.error, "danger");
            } finally {
                this.loading = false;
            }
        },

        cancelEdit() {
            this.resetTest();
            this.changeCurrentView();
        },

        resetTest() {
            this.test = {
                id: null,
                title: "",
                description: "",
                timeLimit: 30,
                settings: {
                    shuffleQuestions: false,
                    shuffleAnswers: false,
                    showCorrectAnswersAfterFinish: false,
                    allowRetake: true,
                    allowQuestionNavigation: true,
                    randomQuestionCount: 0,
                    isAvailable: true,
                    availableFrom: "",
                    availableTo: "",
                },
                grading: [
                    {
                        minScore: 0,
                        max_score: 59,
                        grade: "Неудовлетворительно",
                    },
                    { minScore: 60, max_score: 74, grade: "Удовлетворительно" },
                    { minScore: 75, max_score: 89, grade: "Хорошо" },
                    { minScore: 90, max_score: 100, grade: "Отлично" },
                ],
                questions: [],
            };
            this.isEditing = false;
            this.activeQuestionId = null;
        },

        showImportModal() {
            this.importPreview = null;
            this.importErrors = [];
            this.selectedFile = null;
            if (this.$refs.fileInputCreator) {
                this.$refs.fileInputCreator.value = "";
            }

            this.$nextTick(() => {
                const modalElement =
                    document.getElementById("importModalCreator");
                if (modalElement) {
                    const modal = new bootstrap.Modal(modalElement);
                    modal.show();
                }
            });
        },

        handleFileSelect(event) {
            const file = event.target.files[0];
            if (!file) return;

            this.selectedFile = file;
            this.importPreview = null;
            this.importErrors = [];

            const reader = new FileReader();
            reader.onload = (e) => {
                try {
                    const testData = JSON.parse(e.target.result);
                    this.validateTestFile(testData);
                    this.importPreview = testData;
                } catch (error) {
                    this.importErrors = [
                        "Ошибка чтения файла: неверный формат JSON",
                    ];
                    console.error("Ошибка импорта:", error);
                }
            };
            reader.readAsText(file);
        },

        validateTestFile(testData) {
            this.importErrors = [];

            const requiredFields = ["title", "timeLimit", "questions"];
            requiredFields.forEach((field) => {
                if (!testData[field]) {
                    this.importErrors.push(
                        `Отсутствует обязательное поле: ${field}`
                    );
                }
            });

            if (testData.title && typeof testData.title !== "string") {
                this.importErrors.push('Поле "title" должно быть строкой');
            }

            if (testData.timeLimit && typeof testData.timeLimit !== "number") {
                this.importErrors.push('Поле "timeLimit" должно быть числом');
            }

            if (testData.questions && !Array.isArray(testData.questions)) {
                this.importErrors.push('Поле "questions" должно быть массивом');
            }

            if (testData.questions && Array.isArray(testData.questions)) {
                testData.questions.forEach((question, index) => {
                    if (!question.text) {
                        this.importErrors.push(
                            `Вопрос ${index + 1}: отсутствует текст вопроса`
                        );
                    }

                    if (!question.type) {
                        this.importErrors.push(
                            `Вопрос ${index + 1}: отсутствует тип вопроса`
                        );
                    }

                    if (
                        !question.points ||
                        typeof question.points !== "number"
                    ) {
                        this.importErrors.push(
                            `Вопрос ${index + 1}: неверные баллы`
                        );
                    }
                });
            }
        },

        importTestInCreator() {
            if (!this.importPreview || this.importErrors.length > 0) return;

            try {
                this.test = {
                    ...this.importPreview,
                    id: null,
                    title: this.importPreview.title + " (импорт)",
                };

                this.normalizeTestData(this.test);
                this.activeQuestionId = this.test.questions[0]?.id ?? null;

                const modalElement =
                    document.getElementById("importModalCreator");
                if (modalElement) {
                    const modal = bootstrap.Modal.getInstance(modalElement);
                    if (modal) {
                        modal.hide();
                    }
                }

                this.showToast("Тест загружен для редактирования!", "success");
            } catch (error) {
                console.error("Ошибка импорта:", error);
                this.showToast("Ошибка при импорте теста", "danger");
            }
        },

        normalizeTestData(test) {
            // Убедимся, что все необходимые поля существуют
            if (!test.settings) {
                test.settings = {
                    shuffleQuestions: false,
                    shuffleAnswers: false,
                    showCorrectAnswersAfterFinish: false,
                    allowRetake: true,
                    allowQuestionNavigation: true,
                    randomQuestionCount: 0,
                    isAvailable: true,
                    availableFrom: "",
                    availableTo: "",
                };
            }
            if (test.settings.showCorrectAnswersAfterFinish === undefined) {
                test.settings.showCorrectAnswersAfterFinish = false;
            }
            if (test.settings.allowRetake === undefined) {
                test.settings.allowRetake = true;
            }
            if (test.settings.allowQuestionNavigation === undefined) {
                test.settings.allowQuestionNavigation = true;
            }
            if (test.settings.randomQuestionCount === undefined) {
                test.settings.randomQuestionCount = 0;
            }
            if (test.settings.isAvailable === undefined) {
                test.settings.isAvailable = true;
            }
            test.settings.isAvailable = test.settings.isAvailable !== false;
            test.settings.availableFrom = normalizeAvailabilityDateTime(
                test.settings.availableFrom
            );
            test.settings.availableTo = normalizeAvailabilityDateTime(
                test.settings.availableTo
            );

            if (!test.grading || test.grading.length === 0) {
                test.grading = [
                    {
                        minScore: 0,
                        max_score: 59,
                        grade: "Неудовлетворительно",
                    },
                    { minScore: 60, max_score: 74, grade: "Удовлетворительно" },
                    { minScore: 75, max_score: 89, grade: "Хорошо" },
                    { minScore: 90, max_score: 100, grade: "Отлично" },
                ];
            }

            if (!test.questions) {
                test.questions = [];
            }

            // Нормализуем каждый вопрос
            test.questions.forEach((question) => {
                // Для типа "text" обрабатываем оба варианта названия поля
                if (question.type === "text") {
                    if (
                        (!question.options || !Array.isArray(question.options)) &&
                        Array.isArray(question.answers)
                    ) {
                        question.options = [...question.answers];
                    }

                    if (!question.options || !Array.isArray(question.options)) {
                        question.options = [""];
                    }
                }

                if (question.type === "sorting") {
                    if (!question.options || !Array.isArray(question.options)) {
                        question.options = [
                            {
                                id: this.generateId(),
                                text: "",
                                image: null,
                                correctPosition: 0,
                            },
                            {
                                id: this.generateId(),
                                text: "",
                                image: null,
                                correctPosition: 1,
                            },
                        ];
                    }

                    if (
                        !question.correctOrder ||
                        !Array.isArray(question.correctOrder)
                    ) {
                        question.correctOrder = question.options.map(
                            (_, index) => index
                        );
                    }

                    // Убедимся, что у каждого элемента есть ID
                    question.options.forEach((item, index) => {
                        if (!item.id) {
                            item.id = this.generateId();
                        }
                        if (item.correctPosition === undefined) {
                            item.correctPosition = index;
                        }
                    });
                }

                // Для типов с options
                if (["single", "multiple"].includes(question.type)) {
                    if (!question.options || !Array.isArray(question.options)) {
                        question.options = [
                            { text: "", correct: false, image: null },
                            { text: "", correct: false, image: null },
                        ];
                    }
                }

                // Для типа matching
                if (question.type === "matching") {
                    if (!question.options || !Array.isArray(question.options)) {
                        question.options = [
                            {
                                left: "",
                                right: "",
                                leftImage: null,
                            },
                            {
                                left: "",
                                right: "",
                                leftImage: null,
                            },
                        ];
                    }
                }
            });
        },
    },
};
</script>

<style scoped>
.error-jump-badge {
    appearance: none;
    background: none;
    cursor: pointer;
}

.question-card:hover {
    border-color: #0d6efd;
}

.question-card {
    transition: box-shadow 0.2s ease, border-color 0.2s ease;
}

.question-card-expanded {
    box-shadow: 0 10px 25px rgba(13, 110, 253, 0.08);
}

.question-card-header {
    display: flex;
    align-items: stretch;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
}

.question-card-toggle {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex: 1;
    gap: 1rem;
    padding: 0;
    border: 0;
    background: transparent;
    text-align: left;
}

.question-card-main {
    min-width: 0;
    flex: 1;
}

.question-preview {
    margin-top: 0.35rem;
    font-size: 0.9rem;
    line-height: 1.35;
}

.question-card-chevron {
    color: #6c757d;
    font-size: 1rem;
    flex-shrink: 0;
}

.question-actions {
    display: flex;
    align-items: center;
    flex-shrink: 0;
}

.image-preview-container {
    max-width: 100%;
}

.image-item {
    cursor: pointer;
    transition: all 0.3s ease;
}

.image-item:hover {
    transform: scale(1.05);
}

.option-item {
    border-left: 3px solid #e9ecef;
    padding-left: 15px;
    margin-bottom: 15px;
}

.compact-option-item {
    padding-left: 0.75rem;
    margin-bottom: 0.75rem;
}

.compact-media-panel {
    margin-top: 0.5rem;
}

.compact-media-panel summary {
    cursor: pointer;
    color: #0d6efd;
    font-size: 0.9rem;
    user-select: none;
}

.compact-media-panel-inline summary {
    font-size: 0.85rem;
}

.matching-pair {
    background-color: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    border: 1px solid #e9ecef;
}

.statistics-card {
    transition: all 0.3s ease;
}

.statistics-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}
.sortable-ghost {
    opacity: 0.5;
    background: #c8ebfb;
}

.sortable-chosen {
    background-color: #e9ecef;
}

.sortable-drag {
    opacity: 0.8;
    transform: rotate(5deg);
}

.sorting-items-list {
    min-height: 100px;
    padding: 10px;
    background-color: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #dee2e6;
}

.sorting-item {
    transition: all 0.3s ease;
    user-select: none;
}

.sorting-item:hover {
    border-color: #0d6efd;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
}

.drag-handle {
    cursor: grab;
}

.drag-handle:active {
    cursor: grabbing;
}

@media (max-width: 768px) {
    .question-card-header {
        flex-direction: column;
    }

    .question-card-toggle {
        width: 100%;
    }

    .question-actions {
        width: 100%;
        justify-content: flex-end;
    }
}
</style>
