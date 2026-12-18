<template>
    <div class="test-runner my-4">
        <div
            v-if="savedTestState && !userName && !tempUserName"
            class="modal-overlay"
        >
            <div class="restore-dialog card">
                <div class="card-header bg-warning">
                    <h5 class="mb-0">
                        <i class="bi bi-arrow-clockwise"></i> Восстановление
                        теста
                    </h5>
                </div>
                <div class="card-body">
                    <p>У вас есть незавершенный тест!</p>
                    <p>Хотите продолжить с того места, где остановились?</p>

                    <div class="mt-3">
                        <button
                            @click="continueSavedTest"
                            class="btn btn-success me-2"
                        >
                            <i class="bi bi-play-circle"></i> Продолжить
                        </button>
                        <button
                            @click="startNewTest"
                            class="btn btn-outline-secondary"
                        >
                            <i class="bi bi-plus-circle"></i> Отмена
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div
            v-if="showFinishConfirm && selectedTest"
            class="modal-overlay"
        >
            <div class="restore-dialog card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-check2-square"></i> Подтверждение отправки
                    </h5>
                </div>
                <div class="card-body">
                    <p class="mb-2">
                        Вы собираетесь завершить тест
                        <strong>{{ selectedTest.title }}</strong>.
                    </p>
                    <div class="mb-3">
                        <div>
                            Отвечено вопросов:
                            <strong>
                                {{ answeredQuestions.size }} из
                                {{ selectedTest.questions.length }}
                            </strong>
                        </div>
                        <div>
                            Неотвеченных вопросов:
                            <strong>
                                {{
                                    selectedTest.questions.length -
                                    answeredQuestions.size
                                }}
                            </strong>
                        </div>
                        <div>
                            Оставшееся время:
                            <strong>{{ formatTime(timeLeft) }}</strong>
                        </div>
                    </div>

                    <div
                        v-if="
                            selectedTest.questions.length -
                                answeredQuestions.size >
                            0
                        "
                        class="alert alert-warning py-2"
                    >
                        После отправки изменить ответы уже не получится.
                    </div>

                    <div class="d-flex gap-2">
                        <button
                            @click="confirmFinishTest"
                            class="btn btn-success text-white"
                        >
                            <i class="bi bi-send-check"></i> Отправить результат
                        </button>
                        <button
                            @click="closeFinishConfirm"
                            class="btn btn-outline-secondary"
                        >
                            Вернуться к тесту
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div v-else-if="completedAttemptResult" class="test-completion">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-patch-check"></i>
                        Тест завершён: {{ completedAttemptResult.testTitle }}
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <div class="border rounded p-3 h-100">
                                <div class="small text-muted mb-1">Баллы</div>
                                <div class="fs-4 fw-bold">
                                    {{
                                        formatScore(
                                            completedAttemptResult.total_score
                                        )
                                    }}
                                    /
                                    {{
                                        formatScore(
                                            completedAttemptResult.max_score
                                        )
                                    }}
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-3 h-100">
                                <div class="small text-muted mb-1">Процент</div>
                                <div class="fs-4 fw-bold">
                                    {{
                                        formatPercentage(
                                            completedAttemptResult.percentage
                                        )
                                    }}
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-3 h-100">
                                <div class="small text-muted mb-1">Оценка</div>
                                <div class="fs-4 fw-bold">
                                    {{ completedAttemptResult.grade }}
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-3 h-100">
                                <div class="small text-muted mb-1">Время</div>
                                <div class="fs-4 fw-bold">
                                    {{
                                        formatTime(
                                            completedAttemptResult.time_spent
                                        )
                                    }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="completedAttemptResult.showCorrectAnswers"
                        class="alert alert-info"
                    >
                        <i class="bi bi-info-circle me-2"></i>
                        Ниже показан разбор по каждому вопросу с правильными ответами.
                    </div>
                    <div v-else class="alert alert-secondary">
                        <i class="bi bi-eye-slash me-2"></i>
                        Правильные ответы скрыты настройками этого теста.
                    </div>

                    <div
                        v-if="completedAttemptResult.showCorrectAnswers"
                        class="d-flex flex-column gap-3 mb-4"
                    >
                        <div
                            v-for="(qResult, index) in completedAttemptResult.question_results"
                            :key="'completed-' + index"
                            class="border rounded p-3"
                            :class="
                                qResult.isCorrect
                                    ? 'border-success bg-success bg-opacity-10'
                                    : 'border-danger bg-danger bg-opacity-10'
                            "
                        >
                            <div class="fw-semibold mb-2">
                                Вопрос {{ index + 1 }}. {{ qResult.question }}
                            </div>
                            <div class="mb-2">
                                <strong>Ваш ответ:</strong>
                                {{ formatCompletedAnswer(qResult.userAnswer) }}
                            </div>
                            <div class="mb-2">
                                <strong>Правильный ответ:</strong>
                                {{
                                    formatCompletedAnswer(
                                        qResult.correct_answer
                                    )
                                }}
                            </div>
                            <div class="small text-muted">
                                Баллы: {{ formatScore(qResult.score) }}/{{
                                    formatScore(qResult.max_score)
                                }}
                            </div>
                        </div>
                    </div>

                    <button
                        @click="closeCompletedAttempt"
                        class="btn btn-primary"
                    >
                        <i class="bi bi-list-ul"></i> Вернуться к списку тестов
                    </button>
                </div>
            </div>
        </div>
        <!-- Выбор теста -->
        <div v-else-if="!selectedTest" class="test-selection">
            <div v-if="tests.length != 0" class="row">
                <h2 class="mb-4">
                    <i class="bi bi-play-circle"></i> Выберите тест для
                    прохождения
                </h2>
                <div
                    v-for="test in tests"
                    :key="test.id"
                    class="col-md-12 col-lg-12 mb-3"
                >
                    <div
                        class="test-card card h-100"
                        :class="{
                            'opacity-75': isRetakeBlockedForCurrentUser(test),
                            'test-unavailable': !getTestAvailability(test).available,
                        }"
                        @click="selectTest(test)"
                    >
                        <div class="card-body">
                            <h5 class="card-title">{{ test.title }}</h5>
                            <p class="card-text text-muted">
                                {{ test.description }}
                            </p>
                            <div class="d-flex justify-content-between text-sm">
                                <small
                                    ><i class="bi bi-question-circle"></i>
                                    {{ questionCountLabel(test) }}</small
                                >
                                <small
                                    ><i class="bi bi-clock"></i>
                                    {{ test.timeLimit }} мин</small
                                >
                            </div>
                            <div class="mt-2">
                                <small
                                    v-if="test.settings.shuffleQuestions"
                                    class="text-primary"
                                >
                                    <i class="bi bi-shuffle"></i> Перемеш.
                                    вопросы
                                </small>
                                <small
                                    v-if="test.settings.shuffleAnswers"
                                    class="text-success"
                                >
                                    <i class="bi bi-shuffle"></i> Перемеш.
                                    ответы
                                </small>
                                <small
                                    v-if="randomSubsetCount(test) > 0"
                                    class="text-secondary d-block mt-1"
                                >
                                    <i class="bi bi-dice5"></i>
                                    К прохождению случайно
                                    {{ randomSubsetCount(test) }} из
                                    {{ test.questions.length }}
                                </small>
                                <small
                                    v-if="
                                        test.settings &&
                                        test.settings.showCorrectAnswersAfterFinish
                                    "
                                    class="text-info d-block mt-1"
                                >
                                    <i class="bi bi-eye"></i> После завершения
                                    показываются правильные ответы
                                </small>
                                <small
                                    v-if="
                                        test.settings &&
                                        test.settings.allowRetake === false
                                    "
                                    class="text-danger d-block mt-1"
                                >
                                    <i class="bi bi-arrow-repeat"></i>
                                    Повторное прохождение отключено
                                </small>
                                <small
                                    v-if="!getTestAvailability(test).available"
                                    class="text-danger d-block mt-1"
                                >
                                    <i class="bi bi-slash-circle"></i>
                                    {{ getTestAvailability(test).message }}
                                </small>
                                <small
                                    v-else-if="
                                        test.settings?.isAvailable !== false &&
                                        (test.settings?.availableFrom ||
                                            test.settings?.availableTo)
                                    "
                                    class="text-muted d-block mt-1"
                                >
                                    <i class="bi bi-calendar-range"></i>
                                    Доступен:
                                    {{ getTestAvailabilityWindow(test) }}
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ввод имени (если требуется) -->
        <div v-else-if="selectedTest && !userName" class="user-name-section">
                <div class="card">
                    <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-person"></i> Введите ваше имя
                    </h5>
                </div>
                    <div class="card-body">
                        <div
                            v-if="
                                selectedTest &&
                                selectedTest.settings?.allowRetake === false &&
                                isRetakeBlockedForUser(
                                    selectedTest,
                                    tempUserName
                                )
                            "
                            class="alert alert-warning"
                        >
                            Для этого имени повторное прохождение уже недоступно.
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Ваше имя:</label>
                        <input
                            v-model="tempUserName"
                            type="text"
                            class="form-control"
                            placeholder="Введите ваше имя"
                            maxlength="50"
                        />
                        <div class="form-text">
                            Имя будет сохранено вместе с результатами теста.
                        </div>
                    </div>

                    <button
                        @click="startTestWithName"
                        :disabled="
                            !tempUserName.trim() ||
                            (selectedTest &&
                                selectedTest.settings?.allowRetake === false &&
                                isRetakeBlockedForUser(
                                    selectedTest,
                                    tempUserName
                                ))
                        "
                        class="btn btn-primary"
                    >
                        <i class="bi bi-play-circle"></i> Начать тест
                    </button>
                </div>
            </div>
        </div>

        <!-- Прохождение теста -->
        <div v-else class="test-execution">
            <!-- Информация о пользователе -->
            <div v-if="userName" class="alert alert-info mb-3">
                <i class="bi bi-person"></i> Тестируемый:
                <strong>{{ userName }}</strong>
            </div>

            <!-- Информация о настройках теста -->
            <div
                v-if="
                    selectedTest.settings.shuffleQuestions ||
                    selectedTest.settings.shuffleAnswers ||
                    randomSubsetCount(selectedTest) > 0
                "
                class="alert alert-info mb-3"
            >
                <i class="bi bi-shuffle"></i>
                <strong>Настройки теста:</strong>
                <span
                    v-if="randomSubsetCount(selectedTest) > 0"
                    class="ms-2 d-block mt-1"
                >
                    <i class="bi bi-dice5"></i>
                    Задаётся случайная выборка:
                    {{ randomSubsetCount(selectedTest) }} вопросов из
                    {{ selectedTest._bankQuestionCount ||
                        selectedTest.questions.length
                    }}
                    в банке
                </span>
                <span
                    v-if="selectedTest.settings.shuffleQuestions"
                    class="ms-2"
                >
                    <i class="bi bi-check-circle"></i> Вопросы перемешаны
                </span>
                <span v-if="selectedTest.settings.shuffleAnswers" class="ms-2">
                    <i class="bi bi-check-circle"></i> Ответы перемешаны
                </span>
                <span
                    v-if="selectedTest.settings.showCorrectAnswersAfterFinish"
                    class="ms-2"
                >
                    <i class="bi bi-eye"></i> После завершения будут показаны
                    правильные ответы
                </span>
                <span
                    v-if="selectedTest.settings.allowRetake === false"
                    class="ms-2"
                >
                    <i class="bi bi-arrow-repeat"></i> Повторное прохождение
                    отключено
                </span>
                <span class="ms-2">
                    <i
                        class="bi"
                        :class="
                            canJumpBetweenQuestions
                                ? 'bi-grid-3x3-gap'
                                : 'bi-arrow-left-right'
                        "
                    ></i>
                    {{
                        canJumpBetweenQuestions
                            ? "Свободный переход между вопросами"
                            : "Переход только по порядку"
                    }}
                </span>
            </div>

            <!-- Предупреждение о незаполненном вопросе -->
            <div
                v-if="validationError"
                class="alert alert-danger alert-dismissible fade show mb-3"
            >
                <i class="bi bi-exclamation-circle"></i>
                {{ validationError }}
                <button
                    type="button"
                    class="btn-close"
                    @click="validationError = ''"
                ></button>
            </div>

            <div
                v-if="showTimeWarning"
                class="alert alert-warning alert-dismissible fade show mb-3"
            >
                <i class="bi bi-clock-history"></i>
                Осталось меньше 30 секунд! Неотвеченные вопросы не будут
                засчитаны.
            </div>

            <!-- Таймер и навигация -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <div class="question-navigation card border-0 shadow-sm">
                        <div
                            class="card-body py-3 d-flex justify-content-between align-items-center flex-wrap gap-2"
                        >
                            <div>
                                <div class="fw-semibold">
                                    Вопрос {{ currentQuestionIndex + 1 }} из
                                    {{ selectedTest.questions.length }}
                                </div>
                                <small class="text-muted">
                                    Отвечено: {{ answeredQuestions.size }}/{{
                                        selectedTest.questions.length
                                    }}
                                </small>
                            </div>
                            <div class="small text-muted">
                                {{
                                    canJumpBetweenQuestions
                                        ? "Можно перейти к любому номеру вопроса"
                                        : "Переход по номерам отключён автором теста"
                                }}
                            </div>
                        </div>
                        <div class="card-footer bg-white border-0 pt-0">
                            <div class="question-number-grid">
                                <button
                                    v-for="i in selectedTest.questions.length"
                                    :key="i"
                                    type="button"
                                    class="question-number-button"
                                    :class="{
                                        answered: answeredQuestions.has(i - 1),
                                        current: currentQuestionIndex === i - 1,
                                        unanswered:
                                            !answeredQuestions.has(i - 1) &&
                                            currentQuestionIndex !== i - 1,
                                    }"
                                    :disabled="!canJumpBetweenQuestions"
                                    @click="goToQuestion(i - 1)"
                                    :title="`Вопрос ${i}${
                                        answeredQuestions.has(i - 1)
                                            ? ' (отвечен)'
                                            : ' (не отвечен)'
                                    }`"
                                >
                                    {{ i }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div
                        class="timer alert"
                        :class="[timerClass, { expired: timeLeft <= 0 }]"
                    >
                        <i class="bi bi-clock"></i>
                        {{
                            timeLeft > 0
                                ? formatTime(timeLeft)
                                : "Время истекло!"
                        }}
                    </div>
                </div>
            </div>

            <!-- Вопрос -->
            <div
                class="card mb-4"
                :class="{
                    'required-question':
                        !answeredQuestions.has(currentQuestionIndex),
                    'answered-question':
                        answeredQuestions.has(currentQuestionIndex),
                }"
            >
                <div
                    class="card-header bg-light d-flex justify-content-between align-items-center"
                >
                    <h5 class="mb-0">
                        <span
                            v-if="!answeredQuestions.has(currentQuestionIndex)"
                            class="text-danger me-2"
                        >
                            <i class="bi bi-exclamation-circle"></i>
                        </span>
                        <span v-else class="text-success me-2">
                            <i class="bi bi-check-circle"></i>
                        </span>
                        Вопрос {{ currentQuestionIndex + 1 }}
                        <small
                            v-if="selectedTest.settings.shuffleQuestions"
                            class="text-muted"
                        >
                            (порядок перемешан)
                        </small>
                    </h5>
                    <span class="badge bg-secondary"
                        >{{ formatScore(currentQuestion.points) }} баллов</span
                    >
                </div>
                <div class="card-body">
                    <!-- Текст вопроса и изображение -->
                    <div class="mb-3">
                        <h6 class="card-title">{{ currentQuestion.text }}</h6>
                        <!-- Изображение вопроса -->
                        <div
                            v-if="currentQuestion.image"
                            class="mt-3 text-center"
                        >
                            <div class="image-container">
                                <img
                                    :src="currentQuestion.image"
                                    class="img-fluid rounded zoomable-image"
                                    style="max-height: 300px; cursor: zoom-in"
                                    @click="
                                        openImageModal(
                                            currentQuestion.image,
                                            'Изображение к вопросу'
                                        )
                                    "
                                    :title="'Нажмите для увеличения'"
                                />
                            </div>
                        </div>
                    </div>

                    <p class="text-muted">
                        <i class="bi bi-star"></i> Баллы:
                        {{ formatScore(currentQuestion.points) }}
                    </p>

                    <div
                        v-if="currentQuestion.type === 'single'"
                        class="answers"
                    >
                        <div
                            v-for="(option, index) in currentShuffledOptions"
                            :key="index"
                            class="form-check mb-3 border rounded d-flex align-items-center px-3"
                        >
                            <div class="">
                                <input
                                    :id="
                                        'option' +
                                        index +
                                        'q' +
                                        currentQuestion.id
                                    "
                                    type="radio"
                                    :name="'question' + currentQuestionIndex"
                                    :value="String(option.originalIndex)"
                                    v-model.number="currentUserAnswer"
                                    class="form-check-input px-2"
                                />
                            </div>
                            <label
                                :for="
                                    'option' + index + 'q' + currentQuestion.id
                                "
                                class="form-check-label w-100 h-100 py-3"
                            >
                                <div class="px-1">
                                    <span class="flex-grow-1">{{
                                        option.text
                                    }}</span>
                                    <!-- Изображение варианта -->
                                    <div v-if="option.image" class="ms-3">
                                        <div class="option-image-container">
                                            <img
                                                :src="option.image"
                                                class="img-thumbnail zoomable-image"
                                                style="
                                                    max-height: 80px;
                                                    cursor: zoom-in;
                                                "
                                                @click="
                                                    openImageModal(
                                                        option.image,
                                                        'Изображение варианта ответа'
                                                    )
                                                "
                                                :title="'Нажмите для увеличения'"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Множественный выбор - ПРОСТОЙ ПОДХОД -->
                    <div
                        v-else-if="currentQuestion.type === 'multiple'"
                        class="answers"
                    >
                        <div
                            v-for="(option, index) in currentShuffledOptions"
                            :key="index"
                            class="form-check mb-3 border rounded d-flex align-items-center px-3"
                        >
                            <div>
                                <input
                                    :id="
                                        'option' +
                                        index +
                                        'q' +
                                        currentQuestion.id
                                    "
                                    type="checkbox"
                                    :value="option.originalIndex"
                                    v-model="currentMultipleChoiceAnswer"
                                    class="form-check-input"
                                />
                            </div>
                            <label
                                :for="
                                    'option' + index + 'q' + currentQuestion.id
                                "
                                class="form-check-label w-100 h-100 py-3"
                            >
                                <div>
                                    <span class="flex-grow-1">{{
                                        option.text
                                    }}</span>
                                    <!-- Изображение варианта -->
                                    <div v-if="option.image" class="ms-3">
                                        <div class="option-image-container">
                                            <img
                                                :src="option.image"
                                                class="img-thumbnail zoomable-image"
                                                style="
                                                    max-height: 80px;
                                                    cursor: zoom-in;
                                                "
                                                @click="
                                                    openImageModal(
                                                        option.image,
                                                        'Изображение варианта ответа'
                                                    )
                                                "
                                                :title="'Нажмите для увеличения'"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Да/Нет -->
                    <div
                        v-else-if="currentQuestion.type === 'truefalse'"
                        class="answers"
                    >
                        <div class="row">
                            <div class="col-md-6">
                                <div
                                    class="form-check border rounded d-flex align-items-center px-3"
                                >
                                    <div>
                                        <input
                                            :id="
                                                'true-' +
                                                currentQuestionIndex +
                                                'q' +
                                                currentQuestion.id
                                            "
                                            type="radio"
                                            :name="
                                                'question' +
                                                currentQuestionIndex
                                            "
                                            value="true"
                                            v-model="currentUserAnswer"
                                            class="form-check-input"
                                        />
                                    </div>
                                    <label
                                        :for="
                                            'true-' +
                                            currentQuestionIndex +
                                            'q' +
                                            currentQuestion.id
                                        "
                                        class="form-check-label fs-5 fw-bold text-success form-check-label w-100 h-100 py-3"
                                    >
                                        <i class="bi bi-check-circle"></i>
                                        Да
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div
                                    class="form-check border rounded d-flex align-items-center px-3"
                                >
                                    <div>
                                        <input
                                            :id="
                                                'false-' +
                                                currentQuestionIndex +
                                                'q' +
                                                currentQuestion.id
                                            "
                                            type="radio"
                                            :name="
                                                'question' +
                                                currentQuestionIndex
                                            "
                                            value="false"
                                            v-model="currentUserAnswer"
                                            class="form-check-input"
                                        />
                                    </div>
                                    <label
                                        :for="
                                            'false-' +
                                            currentQuestionIndex +
                                            'q' +
                                            currentQuestion.id
                                        "
                                        class="form-check-label fs-5 fw-bold text-danger form-check-label w-100 h-100 py-3"
                                    >
                                        <i class="bi bi-x-circle"></i> Нет
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Свободный ввод -->
                    <div
                        v-else-if="currentQuestion.type === 'text'"
                        class="answers"
                    >
                        <input
                            v-model="currentUserAnswer"
                            class="form-control"
                            placeholder="Введите ваш ответ..."
                        />
                    </div>

                    <!-- Сопоставление -->
                    <div
                        v-else-if="currentQuestion.type === 'matching'"
                        class="answers"
                    >
                        <div
                            v-for="(pair, index) in currentShuffledPairs"
                            :key="index"
                            class="row mb-3 align-items-center border rounded p-3"
                        >
                            <div class="col-md-5">
                                <div class="d-flex align-items-center">
                                    <span class="fw-bold me-2">{{
                                        pair.left
                                    }}</span>

                                    <div v-if="pair.leftImage" class="ms-2">
                                        <div class="option-image-container">
                                            <img
                                                :src="pair.leftImage"
                                                class="img-thumbnail zoomable-image"
                                                style="
                                                    max-height: 60px;
                                                    cursor: zoom-in;
                                                "
                                                @click="
                                                    openImageModal(
                                                        pair.leftImage,
                                                        'Изображение левой части'
                                                    )
                                                "
                                                :title="'Нажмите для увеличения'"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2 text-center">
                                <i class="bi bi-arrow-right fs-4"></i>
                            </div>
                            <div class="col-md-5">
                                <select
                                    v-model="currentMatchingAnswer[index]"
                                    class="form-select"
                                    @change="onMatchingChange(index, $event)"
                                >
                                    <option value="">
                                        Выберите соответствие
                                    </option>
                                    <option
                                        v-for="rightOption in currentShuffledRightOptions"
                                        :key="rightOption"
                                        :value="rightOption"
                                    >
                                        {{ rightOption }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div
                        v-else-if="currentQuestion.type === 'sorting'"
                        class="answers"
                    >
                        <div class="alert alert-info mb-3">
                            <i class="bi bi-arrow-down-up"></i>
                            <strong>Инструкция:</strong> Расположите элементы в
                            правильном порядке, перетаскивая их с помощью мыши
                        </div>

                        <!-- Область сортировки -->
                        <div
                            class="sorting-area"
                            @dragover.prevent
                            @drop="handleDrop"
                        >
                            <div
                                v-for="(itemId, index) in currentSortingAnswer"
                                :key="itemId"
                                class="sorting-item mb-2 border rounded p-3"
                                draggable="true"
                                @dragstart="handleDragStart($event, index)"
                                @dragover.prevent
                                :data-index="index"
                            >
                                <div class="d-flex align-items-center">
                                    <div
                                        class="drag-handle me-3 text-muted"
                                        style="cursor: grab"
                                    >
                                        <i class="bi bi-grip-vertical fs-5"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        {{ getSortingItemText(itemId) }}
                                    </div>

                                    <div class="position-badge ms-3">
                                        <span class="badge bg-secondary">{{
                                            index + 1
                                        }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Навигация -->
            <div class="d-flex justify-content-between">
                <button
                    @click="previousQuestion"
                    :disabled="currentQuestionIndex === 0"
                    class="btn btn-outline-primary"
                >
                    <i class="bi bi-arrow-left"></i> Назад
                </button>

                <button
                    v-if="
                        currentQuestionIndex < selectedTest.questions.length - 1
                    "
                    @click="validateAndNextQuestion"
                    class="btn btn-primary"
                >
                    Следующий <i class="bi bi-arrow-right"></i>
                </button>

                <button
                    v-else
                    @click="validateAndFinishTest"
                    class="btn btn-success text-white"
                >
                    <i class="bi bi-check-circle"></i> Завершить тест
                </button>
            </div>
        </div>
        <div
            v-if="showImageModal"
            class="modal fade show d-block"
            tabindex="-1"
            role="dialog"
            style="background-color: rgba(0, 0, 0, 0.8)"
        >
            <div
                class="modal-dialog modal-dialog-centered modal-xl"
                role="document"
            >
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ modalTitle }}</h5>
                        <button
                            type="button"
                            class="btn-close"
                            @click="closeImageModal"
                        ></button>
                    </div>
                    <div class="modal-body text-center">
                        <img
                            :src="modalImageUrl"
                            class="img-fluid"
                            style="max-height: 70vh"
                        />
                    </div>
                    <div class="modal-footer">
                        <button
                            type="button"
                            class="btn btn-secondary"
                            @click="closeImageModal"
                        >
                            <i class="bi bi-x-lg"></i> Закрыть
                        </button>
                        <button
                            type="button"
                            class="btn btn-primary"
                            @click="downloadImage"
                        >
                            <i class="bi bi-download"></i> Скачать
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { confirmAction } from "../utils/uiHelpers";
import {
    getAvailabilityWindowText,
    getTestAvailability as resolveTestAvailability,
} from "../utils/testAvailability";

export default {
    name: "TestRunner",
    props: ["datasend", "tests", "resourceId", "showToast", "blockForTest"],
    data() {
        return {
            selectedTest: null,
            currentQuestionIndex: 0,
            timeLeft: 0,
            timer: null,
            timerActive: false,
            userName: "",
            tempUserName: "",
            // Для перемешивания
            shuffledQuestions: [],
            shuffledOptionsMap: new Map(),
            shuffledPairsMap: new Map(),
            // Для валидации
            validationError: "",
            // Для отслеживания отвеченных вопросов
            answeredQuestions: new Set(),
            // Временные массивы для сложных типов вопросов
            multipleChoiceAnswers: [], // Для множественного выбора
            matchingAnswers: [], // Для сопоставления
            userAnswersByOriginalIndex: new Map(),
            touchedSortingQuestions: new Set(),
            // Для навигации по отображенным вопросам
            displayedQuestionToOriginal: new Map(),
            originalToDisplayedQuestion: new Map(),
            showImageModal: false,
            modalImageUrl: "",
            modalTitle: "",
            lastHiddenTime: null,
            savedTestState: null,
            restoreAttempted: false,
            showFinishConfirm: false,
            completedAttemptResult: null,
            currentAttemptId: null,
            serverTimezone: "UTC",
            serverTimeOffsetMs: 0,
            serverNowMs: Date.now(),
            serverTimeTimer: null,
        };
    },
    computed: {
        currentQuestion() {
            if (!this.selectedTest) return null;

            if (
                this.selectedTest.settings.shuffleQuestions &&
                this.shuffledQuestions.length > 0
            ) {
                return this.shuffledQuestions[this.currentQuestionIndex];
            }

            return this.selectedTest.questions[this.currentQuestionIndex];
        },

        currentShuffledOptions() {
            // Если есть перемешанные варианты - используем их
            const shuffled = this.shuffledOptionsMap.get(
                this.currentQuestionIndex
            );
            if (shuffled && shuffled.length > 0) {
                return shuffled;
            }

            // Иначе используем оригинальные варианты
            if (this.currentQuestion && this.currentQuestion.options) {
                return this.currentQuestion.options.map((option, index) => ({
                    ...option,
                    originalIndex: index,
                }));
            }

            return [];
        },

        currentShuffledPairs() {
            const data = this.shuffledPairsMap.get(this.currentQuestionIndex);
            if (data && data.options) {
                // было: data.pairs
                return data.options; // было: data.pairs
            }

            // Иначе используем оригинальные пары
            if (this.currentQuestion && this.currentQuestion.options) {
                return this.currentQuestion.options.map((pair, index) => ({
                    ...pair,
                    originalIndex: index,
                }));
            }

            return [];
        },

        currentShuffledRightOptions() {
            const data = this.shuffledPairsMap.get(this.currentQuestionIndex);
            if (data && data.rightOptions) {
                return data.rightOptions;
            }

            // Иначе используем оригинальные правые части
            if (this.currentQuestion && this.currentQuestion.options) {
                return this.currentQuestion.options.map((pair) => pair.right);
            }

            return [];
        },

        progress() {
            if (!this.selectedTest) {
                this.blockForTest(false);
                return 0;
            }
            this.blockForTest();
            return (
                ((this.currentQuestionIndex + 1) /
                    this.selectedTest.questions.length) *
                100
            );
        },

        timerClass() {
            if (this.timeLeft < 300) {
                return "timer-warning alert-danger";
            } else if (this.timeLeft < 600) {
                return "alert-warning";
            }
            return "alert-info";
        },
        canJumpBetweenQuestions() {
            return (
                this.selectedTest?.settings?.allowQuestionNavigation !== false
            );
        },
        currentOriginalIndex() {
            if (!this.currentQuestion) return -1;
            const idx =
                this.currentQuestion.originalIndex !== undefined
                    ? this.currentQuestion.originalIndex
                    : this.currentQuestionIndex;
            return idx >= 0 ? idx : -1;
        },

        showTimeWarning() {
            return this.timeLeft <= 30 && this.timeLeft > 0;
        },

        currentUserAnswer: {
            get() {
                if (this.currentOriginalIndex === -1) {
                    return this.getDefaultAnswerValue();
                }

                const answer = this.userAnswersByOriginalIndex.get(
                    this.currentOriginalIndex
                );

                // Если это вопрос с одиночным выбором и ответ - строка, преобразуем в число
                if (
                    this.currentQuestion?.type === "single" &&
                    typeof answer === "string"
                ) {
                    return answer !== "" ? Number(answer) : "";
                }

                return answer ?? this.getDefaultAnswerValue();
            },
            set(value) {
                if (this.currentOriginalIndex !== -1) {
                    // Сохраняем значение как есть
                    this.userAnswersByOriginalIndex.set(
                        this.currentOriginalIndex,
                        value
                    );
                    // Обновляем статус отвеченности
                    this.updateAnsweredStatus();
                }
            },
        },

        currentMultipleChoiceAnswer: {
            get() {
                // Получаем ответ напрямую из хранилища
                if (this.currentOriginalIndex === -1) return [];

                const answer = this.userAnswersByOriginalIndex.get(
                    this.currentOriginalIndex
                );

                if (Array.isArray(answer)) {
                    // Фильтруем пустые значения и преобразуем в числа
                    return answer
                        .filter(
                            (item) =>
                                item !== null &&
                                item !== undefined &&
                                item !== ""
                        )
                        .map((item) => Number(item));
                }

                // Если ответ не массив, возвращаем пустой массив
                return [];
            },
            set(value) {
                if (this.currentOriginalIndex !== -1) {
                    // Фильтруем пустые значения и сохраняем как числа
                    const filteredValue = Array.isArray(value)
                        ? value
                              .filter(
                                  (item) =>
                                      item !== null &&
                                      item !== undefined &&
                                      item !== ""
                              )
                              .map((item) => Number(item))
                        : [];

                    this.userAnswersByOriginalIndex.set(
                        this.currentOriginalIndex,
                        filteredValue
                    );
                    this.updateAnsweredStatus();
                }
            },
        },

        currentMatchingAnswer: {
            get() {
                const originalIndex = this.currentOriginalIndex;
                const answer =
                    this.userAnswersByOriginalIndex.get(originalIndex);

                if (Array.isArray(answer)) {
                    return [...answer];
                }

                // Создаем массив нужной длины для сопоставления
                const length = this.currentQuestion?.options?.length || 0;
                const newArray = new Array(length).fill("");

                // Сохраняем инициализированный массив
                if (originalIndex !== -1) {
                    this.userAnswersByOriginalIndex.set(originalIndex, [
                        ...newArray,
                    ]);
                }

                return newArray;
            },
            set(value) {
                const originalIndex = this.currentOriginalIndex;
                if (originalIndex !== -1) {
                    this.userAnswersByOriginalIndex.set(
                        originalIndex,
                        Array.isArray(value) ? [...value] : []
                    );
                }
            },
        },

        currentSortingAnswer: {
            get() {
                const originalIndex = this.currentOriginalIndex;
                const answer =
                    this.userAnswersByOriginalIndex.get(originalIndex);

                if (Array.isArray(answer) && answer.length > 0) {
                    return [...answer];
                }

                const defaultOrder = this.buildInitialSortingOrder();

                if (originalIndex !== -1 && defaultOrder.length > 0) {
                    this.userAnswersByOriginalIndex.set(originalIndex, [
                        ...defaultOrder,
                    ]);
                    return [...defaultOrder];
                }

                return defaultOrder;
            },
            set(value) {
                const originalIndex = this.currentOriginalIndex;
                if (originalIndex !== -1) {
                    this.userAnswersByOriginalIndex.set(originalIndex, [
                        ...value,
                    ]);
                    this.updateAnsweredStatus();
                }
            },
        },
    },

    mounted() {
        document.addEventListener(
            "visibilitychange",
            this.handleVisibilityChange
        );
        document.addEventListener("keydown", this.handleKeydown);
        window.addEventListener("beforeunload", this.handleBeforeUnload);

        this.syncServerClock(this.tests);
        this.serverTimeTimer = setInterval(() => {
            this.serverNowMs = Date.now() + this.serverTimeOffsetMs;
        }, 30000);

        this.checkForSavedTest();
    },
    watch: {
        tests: {
            handler() {
                this.syncServerClock(this.tests);
                this.checkForSavedTest();
            },
            deep: true,
        },
        resourceId() {
            this.checkForSavedTest();
        },
    },

    methods: {
        syncServerClock(tests) {
            const sample = (tests || []).find((test) => test.server_now);
            if (sample?.server_now) {
                if (sample.server_timezone) {
                    this.serverTimezone = sample.server_timezone;
                }
                this.serverTimeOffsetMs =
                    Date.parse(sample.server_now) - Date.now();
            }
            this.serverNowMs = Date.now() + this.serverTimeOffsetMs;
        },
        getTestAvailability(test) {
            return resolveTestAvailability(
                test?.settings,
                this.serverNowMs,
                test?.server_timezone || this.serverTimezone || "UTC"
            );
        },
        getTestAvailabilityWindow(test) {
            return getAvailabilityWindowText(test?.settings);
        },
        randomSubsetCount(test) {
            if (!test?.settings) return 0;
            const n = parseInt(test.settings.randomQuestionCount, 10);
            if (!n || n <= 0) return 0;
            const bank =
                test._bankQuestionCount ?? test.questions?.length ?? 0;
            if (n >= bank) return 0;
            return n;
        },
        getCompletedAttemptsStorageKey() {
            return "completedTestAttempts";
        },
        readCompletedAttempts() {
            try {
                return JSON.parse(
                    localStorage.getItem(
                        this.getCompletedAttemptsStorageKey()
                    ) || "{}"
                );
            } catch (error) {
                return {};
            }
        },
        normalizeUserNameForAttempt(userName) {
            return (userName || "").trim().toLowerCase();
        },
        saveCompletedAttempt(testId, userName) {
            const normalizedUserName =
                this.normalizeUserNameForAttempt(userName);

            if (!testId || !normalizedUserName) {
                return;
            }

            const attempts = this.readCompletedAttempts();
            if (!Array.isArray(attempts[testId])) {
                attempts[testId] = [];
            }

            if (!attempts[testId].includes(normalizedUserName)) {
                attempts[testId].push(normalizedUserName);
            }

            localStorage.setItem(
                this.getCompletedAttemptsStorageKey(),
                JSON.stringify(attempts)
            );
        },
        isRetakeBlockedForUser(test, userName) {
            if (!test?.settings || test.settings.allowRetake !== false) {
                return false;
            }

            const normalizedUserName =
                this.normalizeUserNameForAttempt(userName);
            if (!normalizedUserName) {
                return false;
            }

            const attempts = this.readCompletedAttempts();
            return Array.isArray(attempts[test.id])
                ? attempts[test.id].includes(normalizedUserName)
                : false;
        },
        isRetakeBlockedForCurrentUser(test) {
            return this.isRetakeBlockedForUser(test, this.tempUserName);
        },
        /** Безопасная длительность теста в секундах (избегаем NaN и 0). */
        getTestDurationSeconds() {
            if (!this.selectedTest) {
                return 30 * 60;
            }
            const raw = this.selectedTest.timeLimit;
            const minutes = Number(raw);
            if (!Number.isFinite(minutes) || minutes <= 0) {
                return 30 * 60;
            }
            return Math.floor(minutes * 60);
        },

        normalizeTestSettings(test) {
            if (!test) {
                return;
            }

            if (!test.settings) {
                test.settings = {};
            }

            if (test.settings.shuffleQuestions === undefined) {
                test.settings.shuffleQuestions = false;
            }

            if (test.settings.shuffleAnswers === undefined) {
                test.settings.shuffleAnswers = false;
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
        },
        questionCountLabel(test) {
            const bank = test.questions?.length ?? 0;
            const n = this.randomSubsetCount(test);
            if (n > 0 && n < bank) {
                return `${bank} в банке, к прохождению - ${n}`;
            }
            return `${bank} вопросов`;
        },
        startNewTest() {
            localStorage.removeItem("testProgress");
            this.savedTestState = null;
            this.selectedTest = null;
            this.timerActive = false;
        },
        continueSavedTest() {
            const restored = this.prepareSavedTestSession();
            if (restored) {
                const applied = this.applyRestoredState();
                if (applied) {
                    return;
                }
                this.showToast(
                    "Сохранённая сессия истекла или повреждена. Начните тест заново.",
                    "warning"
                );
            } else {
                this.showToast("Тест не найден", "error");
            }
            localStorage.removeItem("testProgress");
            this.savedTestState = null;
        },
        handleBeforeUnload(event) {
            if (this.selectedTest && this.userName) {
                this.saveTestState();
            }
        },

        checkForSavedTest() {
            this.restoreTestState();
        },
        savedStateBelongsToCurrentDocument(state) {
            if (!state?.testId) {
                return false;
            }

            const tests = Array.isArray(this.tests) ? this.tests : [];
            const hasTestInCurrentDocument = tests.some(
                (test) => test.id === state.testId
            );

            if (!hasTestInCurrentDocument) {
                return false;
            }

            if (state.resourceId === undefined || state.resourceId === null) {
                return true;
            }

            return String(state.resourceId) === String(this.resourceId);
        },
        saveTestState() {
            if (!this.selectedTest || !this.userName) return;

            const state = {
                resourceId: this.resourceId,
                testId: this.selectedTest.id,
                userName: this.userName,
                currentQuestionIndex: this.currentQuestionIndex,
                timeLeft: this.timeLeft,
                answers: Object.fromEntries(this.userAnswersByOriginalIndex),
                questionIds: this.selectedTest.questions.map((q) => q.id),
                attemptId: this.currentAttemptId,
                shuffledQuestions: this.shuffledQuestions,
                shuffledOptionsMap: Array.from(
                    this.shuffledOptionsMap.entries()
                ),
                shuffledPairsMap: Array.from(this.shuffledPairsMap.entries()),
                answeredQuestions: Array.from(this.answeredQuestions),
                touchedSortingQuestions: Array.from(
                    this.touchedSortingQuestions
                ),
                selectedQuestionIds: this.selectedTest.questions.map(
                    (q) => q.id
                ),
                timestamp: Date.now(),
            };

            localStorage.setItem("testProgress", JSON.stringify(state));
        },

        restoreTestState() {
            const saved = localStorage.getItem("testProgress");
            if (!saved) return false;

            try {
                const state = JSON.parse(saved);

                // Проверяем, не прошло ли более 24 часов
                const hoursPassed =
                    (Date.now() - state.timestamp) / (1000 * 60 * 60);
                if (hoursPassed > 24) {
                    localStorage.removeItem("testProgress");
                    this.savedTestState = null;
                    return false;
                }

                if (!this.savedStateBelongsToCurrentDocument(state)) {
                    this.savedTestState = null;
                    return false;
                }

                this.savedTestState = state;
                return true;
            } catch (error) {
                console.error("Ошибка восстановления теста:", error);
                localStorage.removeItem("testProgress");
                return false;
            }
        },

        applyRestoredState() {
            if (!this.savedTestState) return false;

            try {
                // Восстанавливаем основные данные
                this.userName = this.savedTestState.userName;
                this.currentQuestionIndex =
                    this.savedTestState.currentQuestionIndex;
                const maxSec = this.getTestDurationSeconds();
                let restoredSec = Number(this.savedTestState.timeLeft);
                if (!Number.isFinite(restoredSec) || restoredSec < 0) {
                    restoredSec = maxSec;
                }
                this.timeLeft = Math.min(restoredSec, maxSec);
                if (this.timeLeft <= 0) {
                    localStorage.removeItem("testProgress");
                    return false;
                }
                this.currentAttemptId = this.savedTestState.attemptId || null;

                // Восстанавливаем перемешанные вопросы
                this.shuffledQuestions =
                    this.savedTestState.shuffledQuestions || [];

                // Восстанавливаем Map'ы
                this.shuffledOptionsMap = new Map(
                    this.savedTestState.shuffledOptionsMap
                );
                this.shuffledPairsMap = new Map(
                    this.savedTestState.shuffledPairsMap
                );

                // Восстанавливаем ответы
                if (this.savedTestState.answers) {
                    this.userAnswersByOriginalIndex.clear();
                    Object.entries(this.savedTestState.answers).forEach(
                        ([key, value]) => {
                            const originalIndex = parseInt(key);
                            this.userAnswersByOriginalIndex.set(
                                originalIndex,
                                value
                            );
                        }
                    );
                }

                // Восстанавливаем отвеченные вопросы
                this.answeredQuestions = new Set(
                    this.savedTestState.answeredQuestions
                );
                this.touchedSortingQuestions = new Set(
                    this.savedTestState.touchedSortingQuestions || []
                );

                // Инициализируем текущий вопрос
                this.initializeQuestion();

                // Запускаем таймер
                this.startTimer();

                // Очищаем сохраненное состояние
                localStorage.removeItem("testProgress");
                this.savedTestState = null;

                return true;
            } catch (error) {
                console.error("Ошибка применения состояния:", error);
                return false;
            }
        },
        prepareSavedTestSession() {
            const state = this.savedTestState;
            if (!state?.testId) {
                return false;
            }

            const testToRestore = this.tests.find((t) => t.id === state.testId);
            if (!testToRestore || !this.savedStateBelongsToCurrentDocument(state)) {
                return false;
            }

            this.selectedTest = JSON.parse(JSON.stringify(testToRestore));
            this.normalizeTestSettings(this.selectedTest);
            this.userName = state.userName;
            this.savedTestState = state;

            if (state.selectedQuestionIds && state.selectedQuestionIds.length) {
                this.applyQuestionSubsetByIds(state.selectedQuestionIds);
            }

            if (!this.selectedTest.settings) {
                this.selectedTest.settings = {};
            }

            if (this.selectedTest._bankQuestionCount === undefined) {
                this.selectedTest._bankQuestionCount =
                    this.selectedTest.questions.length;
            }

            return true;
        },
        openImageModal(imageUrl, title = "Изображение") {
            this.modalImageUrl = imageUrl;
            this.modalTitle = title;
            this.showImageModal = true;
            document.body.style.overflow = "hidden"; // Отключаем скролл страницы
        },

        closeImageModal() {
            this.showImageModal = false;
            this.modalImageUrl = "";
            this.modalTitle = "";
            document.body.style.overflow = ""; // Восстанавливаем скролл
        },

        downloadImage() {
            if (!this.modalImageUrl) return;

            const link = document.createElement("a");
            link.href = this.modalImageUrl;
            link.download = `image_${Date.now()}.jpg`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        },

        handleKeydown(event) {
            if (event.key === "Escape" && this.showImageModal) {
                this.closeImageModal();
            }
        },
        handleDragStart(event, index) {
            event.dataTransfer.setData("text/plain", index.toString());
        },

        handleDrop(event) {
            event.preventDefault();
            const fromIndex = parseInt(
                event.dataTransfer.getData("text/plain")
            );
            const toElement = event.target.closest(".sorting-item");

            if (toElement) {
                // Получаем индекс элемента-цели
                const sortingItems = document.querySelectorAll(".sorting-item");
                const toIndex = Array.from(sortingItems).indexOf(toElement);

                if (fromIndex !== toIndex && !isNaN(toIndex) && toIndex >= 0) {
                    const newOrder = [...this.currentSortingAnswer];
                    const [movedItem] = newOrder.splice(fromIndex, 1);
                    newOrder.splice(toIndex, 0, movedItem);
                    if (this.currentOriginalIndex !== -1) {
                        this.touchedSortingQuestions.add(
                            this.currentOriginalIndex
                        );
                    }
                    this.currentSortingAnswer = newOrder;
                }
            }
        },

        getDefaultAnswerValue() {
            if (!this.currentQuestion) return "";

            switch (this.currentQuestion.type) {
                case "multiple":
                case "matching":
                    return [];
                case "single":
                    return null;
                default:
                    return "";
            }
        },

        onMatchingChange(index, event) {
            // Для сопоставления
            // Создаем новый массив с обновленным значением
            const newAnswers = [...this.matchingAnswers];
            newAnswers[index] = event?.target?.value ?? "";

            // Обновляем основной ответ
            const originalIndex = this.currentOriginalIndex;
            if (originalIndex !== -1) {
                this.userAnswersByOriginalIndex.set(originalIndex, [
                    ...newAnswers,
                ]);
            }

            // Также обновляем временный массив
            this.matchingAnswers = [...newAnswers];

            this.updateAnsweredStatus();
            this.clearValidationError();
        },

        updateAnsweredStatus() {
            const answer = this.currentUserAnswer;
            const question = this.currentQuestion;

            if (!question) return;

            let hasAnswer = false;

            switch (question.type) {
                case "single":
                    hasAnswer =
                        answer !== null &&
                        answer !== undefined &&
                        answer !== "" &&
                        answer.toString().trim() !== "" &&
                        !isNaN(Number(answer));
                    break;
                case "truefalse":
                    hasAnswer = answer === "true" || answer === "false";
                    break;

                case "text":
                    hasAnswer =
                        answer !== null &&
                        answer !== undefined &&
                        answer !== "" &&
                        answer.toString().trim() !== "";
                    break;
                case "multiple":
                    hasAnswer =
                        Array.isArray(answer) &&
                        answer.length > 0 &&
                        !answer.some(
                            (item) =>
                                item === null ||
                                item === undefined ||
                                item === ""
                        );
                    break;
                case "sorting":
                    hasAnswer =
                        this.touchedSortingQuestions.has(
                            this.currentOriginalIndex
                        ) &&
                        Array.isArray(answer) &&
                        answer.length === (question.options?.length || 0);
                    break;
                case "matching":
                    if (
                        Array.isArray(answer) &&
                        question.options &&
                        answer.length === question.options.length
                    ) {
                        const matchingData = this.shuffledPairsMap.get(
                            this.currentQuestionIndex
                        );
                        if (matchingData) {
                            // Для перемешанных вариантов
                            hasAnswer = answer.every((item, index) => {
                                const availableOptions =
                                    matchingData.rightOptions || [];
                                return (
                                    availableOptions.includes(item) &&
                                    item.trim() !== ""
                                );
                            });
                        } else {
                            // Для неперемешанных вариантов
                            hasAnswer = answer.every(
                                (item) => item && item.trim() !== ""
                            );
                        }
                    }
                    break;
            }

            const displayedIndex = this.currentQuestionIndex;
            if (hasAnswer) {
                this.answeredQuestions.add(displayedIndex);
            } else {
                this.answeredQuestions.delete(displayedIndex);
            }
            if (this.selectedTest && this.userName) {
                this.$nextTick(() => {
                    this.saveTestState();
                });
            }
        },

        startAutoSave() {
            if (this.autoSaveTimer) clearInterval(this.autoSaveTimer);

            this.autoSaveTimer = setInterval(() => {
                if (this.selectedTest && this.userName) {
                    this.saveTestState();
                }
            }, 30000); // 30 секунд
        },

        async selectTest(test) {
            const saved = localStorage.getItem("testProgress");
            if (saved) {
                try {
                    const state = JSON.parse(saved);
                    if (
                        state.testId === test.id &&
                        this.savedStateBelongsToCurrentDocument(state)
                    ) {
                        // Показываем диалог восстановления
                        if (
                            await confirmAction(
                                "У вас есть незавершенный тест. Хотите продолжить?"
                            )
                        ) {
                            this.selectedTest = JSON.parse(
                                JSON.stringify(test)
                            );
                            this.savedTestState = state;
                            this.restoreAttempted = true;
                            return;
                        } else {
                            // Удаляем сохраненный прогресс
                            localStorage.removeItem("testProgress");
                        }
                    }
                } catch (e) {
                    console.error("Ошибка проверки сохраненного теста:", e);
                }
            }
            const availability = this.getTestAvailability(test);
            if (!availability.available) {
                this.showToast(availability.message, "warning");
                return;
            }

            this.selectedTest = JSON.parse(JSON.stringify(test));
            this.normalizeTestSettings(this.selectedTest);
            this.userName = "";
            this.tempUserName = "";
            this.restoreAttempted = false;
        },

        async startTestWithName() {
            if (this.tempUserName.trim()) {
                if (
                    this.selectedTest?.settings?.allowRetake === false &&
                    this.isRetakeBlockedForUser(
                        this.selectedTest,
                        this.tempUserName
                    )
                ) {
                    this.showToast(
                        "Повторное прохождение этого теста для указанного имени запрещено",
                        "warning"
                    );
                    return;
                }

                this.userName = this.tempUserName.trim();

                let restoreMode =
                    this.savedTestState &&
                    this.savedTestState.userName === this.userName;

                if (restoreMode) {
                    const savedTl = Number(this.savedTestState.timeLeft);
                    if (!Number.isFinite(savedTl) || savedTl <= 0) {
                        localStorage.removeItem("testProgress");
                        this.savedTestState = null;
                        restoreMode = false;
                    }
                }

                // Если есть сохраненное состояние и это тот же пользователь
                if (restoreMode) {
                    const restored =
                        this.prepareSavedTestSession() &&
                        this.applyRestoredState();
                    if (restored) {
                        this.showToast(
                            "Тест восстановлен из последней сессии",
                            "info"
                        );
                        return;
                    }
                    this.showToast(
                        "Не удалось восстановить сессию — начата новая попытка.",
                        "warning"
                    );
                }

                // Иначе начинаем новый тест (старый прогресс не смешиваем с новой попыткой)
                const availability = this.getTestAvailability(this.selectedTest);
                if (!availability.available) {
                    this.userName = "";
                    this.showToast(availability.message, "warning");
                    return;
                }
                localStorage.removeItem("testProgress");
                this.savedTestState = null;

                const attemptStarted = await this.startServerAttempt();
                if (!attemptStarted) {
                    return;
                }
                this.initializeTest({ skipRandomSubset: true });
            }
        },
        async startServerAttempt() {
            try {
                const response = await this.datasend(
                    `tests/${this.selectedTest.id}/attempts`,
                    "POST",
                    { user_name: this.userName }
                );
                const attempt = response?.data || {};

                if (!attempt.attempt_id || !attempt.test) {
                    this.showToast("Не удалось создать попытку теста", "error");
                    return false;
                }

                this.currentAttemptId = attempt.attempt_id;
                this.selectedTest = JSON.parse(JSON.stringify(attempt.test));
                this.normalizeTestSettings(this.selectedTest);
                this.syncServerClock([this.selectedTest]);
                return true;
            } catch (error) {
                const serverMessage = error?.payload?.errors
                    ? Object.values(error.payload.errors).flat()[0]
                    : error?.message;
                this.showToast(
                    serverMessage ||
                        "Не удалось начать тест. Попробуйте обновить страницу.",
                    "error"
                );
                return false;
            }
        },

        applyQuestionSubsetByIds(ids) {
            if (!ids?.length || !this.selectedTest?.questions?.length) {
                return;
            }
            const full = [...this.selectedTest.questions];
            this.selectedTest._bankQuestionCount = full.length;
            this.selectedTest.questions = ids
                .map((id) => full.find((q) => q.id === id))
                .filter(Boolean);
        },

        applyRandomQuestionSubset() {
            const pool = [...this.selectedTest.questions];
            const bank = pool.length;
            this.selectedTest._bankQuestionCount = bank;
            const settings = this.selectedTest.settings || {};
            const n = parseInt(settings.randomQuestionCount, 10);
            if (!n || n <= 0 || n >= bank) {
                return;
            }
            for (let i = pool.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [pool[i], pool[j]] = [pool[j], pool[i]];
            }
            this.selectedTest.questions = pool.slice(0, n);
        },

        initializeTest(options = {}) {
            this.lastHiddenTime = null;
            this.normalizeTestSettings(this.selectedTest);
            if (!options.skipRandomSubset) {
                this.applyRandomQuestionSubset();
            } else if (
                this.selectedTest &&
                this.selectedTest._bankQuestionCount === undefined
            ) {
                this.selectedTest._bankQuestionCount =
                    this.selectedTest.questions.length;
            }
            // Перемешиваем вопросы если нужно
            if (this.selectedTest.settings.shuffleQuestions) {
                this.shuffleQuestions();
            } else {
                this.shuffledQuestions = this.selectedTest.questions.map(
                    (q, idx) => ({
                        ...q,
                        originalIndex: idx,
                    })
                );
            }

            // Инициализируем маппинги для перемешанных вопросов
            this.displayedQuestionToOriginal.clear();
            this.originalToDisplayedQuestion.clear();

            this.shuffledQuestions.forEach((question, displayedIndex) => {
                const originalIndex =
                    question.originalIndex !== undefined
                        ? question.originalIndex
                        : displayedIndex;
                this.displayedQuestionToOriginal.set(
                    displayedIndex,
                    originalIndex
                );
                this.originalToDisplayedQuestion.set(
                    originalIndex,
                    displayedIndex
                );
            });

            // Инициализируем userAnswersByOriginalIndex
            this.userAnswersByOriginalIndex.clear();
            this.touchedSortingQuestions.clear();
            this.selectedTest.questions.forEach((question, originalIndex) => {
                switch (question.type) {
                    case "multiple":
                    case "matching":
                        this.userAnswersByOriginalIndex.set(originalIndex, []);
                        break;
                    case "single":
                        this.userAnswersByOriginalIndex.set(
                            originalIndex,
                            null
                        ); // null вместо ""
                        break;
                    default:
                        this.userAnswersByOriginalIndex.set(originalIndex, "");
                }
            });

            this.timeLeft = this.getTestDurationSeconds();
            this.startTimer();
            this.initializeQuestion();
            this.startAutoSave();
            // this.blockForTest();
        },

        shuffleQuestions() {
            const questions = [...this.selectedTest.questions];
            this.shuffledQuestions = questions
                .map((question, originalIndex) => ({
                    ...question,
                    originalIndex: originalIndex, // Сохраняем оригинальный индекс
                }))
                .sort(() => Math.random() - 0.5);
        },

        initializeQuestion() {
            if (!this.currentQuestion) return;

            // Получаем оригинальный индекс текущего вопроса
            const originalIndex = this.currentOriginalIndex;
            if (this.currentQuestion.type === "sorting") {
                this.shuffleSortingItems();
            }
            // Перемешиваем варианты ответов если нужно
            if (this.shouldShuffleAnswers()) {
                this.shuffleQuestionOptions();
                this.shuffleMatchingOptions();
            }

            // Инициализируем временные массивы для сложных типов вопросов
            const currentAnswer =
                originalIndex !== -1
                    ? this.userAnswersByOriginalIndex.get(originalIndex)
                    : this.getDefaultAnswerValue();

            if (this.currentQuestion.type === "multiple") {
                // Для множественного выбора
                this.multipleChoiceAnswers = Array.isArray(currentAnswer)
                    ? [...currentAnswer]
                    : [];
            } else {
                this.multipleChoiceAnswers = [];
            }

            if (this.currentQuestion.type === "matching") {
                // Для сопоставления
                if (Array.isArray(currentAnswer)) {
                    this.matchingAnswers = [...currentAnswer];
                } else {
                    // Создаем массив нужной длины
                    const length = this.currentQuestion.options
                        ? this.currentQuestion.options.length
                        : 0;
                    this.matchingAnswers = new Array(length).fill("");

                    // Если массив не инициализирован, инициализируем его
                    if (
                        !Array.isArray(currentAnswer) &&
                        originalIndex !== -1
                    ) {
                        this.userAnswersByOriginalIndex.set(originalIndex, [
                            ...this.matchingAnswers,
                        ]);
                    }
                }
            } else {
                this.matchingAnswers = [];
            }

            if (this.currentQuestion.type === "sorting") {
                // Проверяем, есть ли у вопроса элементы для сортировки
                if (
                    !this.currentQuestion.options ||
                    this.currentQuestion.options.length === 0
                ) {
                    console.warn(
                        "Вопрос типа sorting не имеет элементов items"
                    );
                    return;
                }

                // Инициализируем ответ для сортировки, если его еще нет
                if (originalIndex !== -1) {
                    const existingAnswer =
                        this.userAnswersByOriginalIndex.get(originalIndex);

                    if (
                        !Array.isArray(existingAnswer) ||
                        existingAnswer.length === 0
                    ) {
                        this.userAnswersByOriginalIndex.set(
                            originalIndex,
                            this.buildInitialSortingOrder()
                        );
                    }
                }
            }

            // Сбрасываем ошибку валидации при инициализации вопроса
            this.validationError = "";

            // Обновляем статус отвеченности
            this.updateAnsweredStatus();
        },
        shouldShuffleAnswers() {
            return this.selectedTest.settings.shuffleAnswers === true;
        },
        shuffleSortingItems() {
            if (!this.currentQuestion.options) return;

            const originalIndex = this.currentOriginalIndex;
            const existingAnswer =
                originalIndex !== -1
                    ? this.userAnswersByOriginalIndex.get(originalIndex)
                    : null;

            if (
                originalIndex !== -1 &&
                (!Array.isArray(existingAnswer) || !existingAnswer.length)
            ) {
                this.userAnswersByOriginalIndex.set(
                    originalIndex,
                    this.buildInitialSortingOrder()
                );
            }
        },

        buildInitialSortingOrder() {
            const defaultOrder = this.currentQuestion?.options
                ? this.currentQuestion.options.map((_, index) => index)
                : [];

            if (
                this.selectedTest?.settings?.shuffleAnswers &&
                this.selectedTest?.settings?.shuffleSorting !== false
            ) {
                const shuffledOrder = [...defaultOrder];
                for (let i = shuffledOrder.length - 1; i > 0; i--) {
                    const j = Math.floor(Math.random() * (i + 1));
                    [shuffledOrder[i], shuffledOrder[j]] = [
                        shuffledOrder[j],
                        shuffledOrder[i],
                    ];
                }
                return shuffledOrder;
            }

            return defaultOrder;
        },

        shuffleQuestionOptions() {
            if (!this.currentQuestion.options) return;
            if (this.shuffledOptionsMap.has(this.currentQuestionIndex)) return;

            const options = [...this.currentQuestion.options];
            const shuffledOptions = options
                .map((option, index) => ({ ...option, originalIndex: index }))
                .sort(() => Math.random() - 0.5);

            this.shuffledOptionsMap.set(
                this.currentQuestionIndex,
                shuffledOptions
            );
        },

        shuffleMatchingOptions() {
            if (!this.currentQuestion.options) return;

            const existingShuffle = this.shuffledPairsMap.get(
                this.currentQuestionIndex
            );
            if (existingShuffle?.options && existingShuffle?.rightOptions) {
                return;
            }

            const pairs = [...this.currentQuestion.options];
            const shuffledPairs = pairs
                .map((pair, index) => ({ ...pair, originalIndex: index }))
                .sort(() => Math.random() - 0.5);

            const shuffledRightOptions = shuffledPairs
                .map((p) => p.right)
                .sort(() => Math.random() - 0.5);

            this.shuffledPairsMap.set(this.currentQuestionIndex, {
                options: shuffledPairs, // было: pairs: shuffledPairs
                rightOptions: shuffledRightOptions,
            });

            // Получаем оригинальный индекс текущего вопроса
            const originalIndex = this.currentOriginalIndex;
            const currentAnswer =
                this.userAnswersByOriginalIndex.get(originalIndex);

            // Инициализируем ответы для matching, если их еще нет
            if (
                !Array.isArray(currentAnswer) ||
                currentAnswer.length !== pairs.length
            ) {
                this.userAnswersByOriginalIndex.set(
                    originalIndex,
                    new Array(pairs.length).fill("")
                );
                this.matchingAnswers = new Array(pairs.length).fill("");
            }
        },

        startTimer() {
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = null;
                this.timerActive = false;
            }
            this.timerActive = true;
            this.timer = setInterval(() => {
                this.timeLeft--;
                if (this.timeLeft <= 0) {
                    clearInterval(this.timer);
                    // При истечении времени сразу завершаем без валидации
                    this.forceFinishTest();
                }
            }, 1000);
        },

        buildSubmissionAnswers() {
            const normalizedAnswers = {};

            this.selectedTest.questions.forEach((question, originalIndex) => {
                const currentAnswer =
                    this.userAnswersByOriginalIndex.get(originalIndex);

                if (question.type === "matching") {
                    const displayedIndex =
                        this.originalToDisplayedQuestion.get(originalIndex);
                    const matchingData =
                        displayedIndex !== undefined
                            ? this.shuffledPairsMap.get(displayedIndex)
                            : null;

                    if (
                        matchingData &&
                        Array.isArray(matchingData.options) &&
                        Array.isArray(currentAnswer)
                    ) {
                        const normalizedMatchingAnswer = new Array(
                            question.options?.length || 0
                        ).fill("");

                        currentAnswer.forEach((selectedValue, displayedPairIndex) => {
                            const pair =
                                matchingData.options[displayedPairIndex];
                            const targetIndex =
                                pair?.originalIndex ?? displayedPairIndex;
                            normalizedMatchingAnswer[targetIndex] =
                                selectedValue ?? "";
                        });

                        normalizedAnswers[originalIndex] =
                            normalizedMatchingAnswer;
                        return;
                    }
                }

                normalizedAnswers[originalIndex] = currentAnswer;
            });

            return normalizedAnswers;
        },

        getElapsedTime() {
            const totalTime = this.getTestDurationSeconds();
            return Math.max(0, totalTime - Math.max(0, this.timeLeft));
        },

        getAnsweredQuestionsCount() {
            let count = 0;

            this.selectedTest.questions.forEach((question, originalIndex) => {
                const answer = this.userAnswersByOriginalIndex.get(originalIndex);
                if (this.isAnswerComplete(question, answer, originalIndex)) {
                    count++;
                }
            });

            return count;
        },

        isAnswerComplete(question, answer, originalIndex) {
            switch (question.type) {
                case "single":
                    return (
                        answer !== null &&
                        answer !== undefined &&
                        answer !== "" &&
                        !isNaN(Number(answer))
                    );
                case "truefalse":
                    return answer === "true" || answer === "false";
                case "multiple":
                    return Array.isArray(answer) && answer.length > 0;
                case "text":
                    return (
                        answer !== null &&
                        answer !== undefined &&
                        answer.toString().trim() !== ""
                    );
                case "matching":
                    return (
                        Array.isArray(answer) &&
                        answer.length === (question.options?.length || 0) &&
                        answer.every(
                            (item) =>
                                item !== null &&
                                item !== undefined &&
                                item.toString().trim() !== ""
                        )
                    );
                case "sorting":
                    return (
                        this.touchedSortingQuestions.has(originalIndex) &&
                        Array.isArray(answer) &&
                        answer.length === (question.options?.length || 0)
                    );
                default:
                    return false;
            }
        },

        getTrueFalseCorrectValue(options) {
            if (typeof options === "string") {
                return options === "true" ? "true" : "false";
            }

            if (Array.isArray(options)) {
                if (
                    typeof options[0] === "string" &&
                    ["true", "false"].includes(options[0])
                ) {
                    return options[0];
                }

                const correctOption = options.find(
                    (option) => option?.correct === true
                );
                if (correctOption) {
                    const text = correctOption.text
                        ?.toString()
                        .trim()
                        .toLowerCase();
                    if (["да", "верно", "true", "1"].includes(text)) {
                        return "true";
                    }
                }
            }

            return "false";
        },

        evaluateAnswer(question, userAnswer, originalIndex) {
            const isAnswered = this.isAnswerComplete(
                question,
                userAnswer,
                originalIndex
            );

            if (!isAnswered) {
                return {
                    answered: false,
                    isCorrect: false,
                    score: 0,
                };
            }

            let isCorrect = false;

            switch (question.type) {
                case "single": {
                    const correctIndex = question.options?.findIndex(
                        (opt) => opt.correct === true
                    );
                    isCorrect = Number(userAnswer) === correctIndex;
                    break;
                }
                case "multiple": {
                    const correctIndices = [];
                    question.options?.forEach((opt, idx) => {
                        if (opt.correct === true) {
                            correctIndices.push(idx);
                        }
                    });

                    const selectedIndices = Array.isArray(userAnswer)
                        ? userAnswer.map((idx) => Number(idx))
                        : [];

                    const hasAllCorrect = correctIndices.every((idx) =>
                        selectedIndices.includes(idx)
                    );
                    const hasNoWrong = selectedIndices.every((idx) =>
                        correctIndices.includes(idx)
                    );

                    isCorrect = hasAllCorrect && hasNoWrong;
                    break;
                }
                case "truefalse":
                    isCorrect =
                        userAnswer?.toString() ===
                        this.getTrueFalseCorrectValue(question.options);
                    break;
                case "text": {
                    const normalizedUserAnswer =
                        userAnswer?.toString().toLowerCase().trim() || "";
                    const options = Array.isArray(question.options)
                        ? question.options
                        : [];
                    isCorrect = options.some(
                        (correctAnswer) =>
                            normalizedUserAnswer ===
                            correctAnswer?.toString().toLowerCase().trim()
                    );
                    break;
                }
                case "matching": {
                    let correctPairs = 0;
                    const displayedIndex =
                        this.originalToDisplayedQuestion.get(originalIndex);
                    const matchingData =
                        displayedIndex !== undefined
                            ? this.shuffledPairsMap.get(displayedIndex)
                            : null;

                    if (matchingData?.options) {
                        userAnswer.forEach((userRightAnswer, pairIndex) => {
                            const pair = matchingData.options[pairIndex];
                            if (pair && pair.right === userRightAnswer) {
                                correctPairs++;
                            }
                        });
                    } else {
                        userAnswer.forEach((userRightAnswer, pairIndex) => {
                            const pair = question.options?.[pairIndex];
                            if (pair && pair.right === userRightAnswer) {
                                correctPairs++;
                            }
                        });
                    }

                    isCorrect =
                        correctPairs === (question.options?.length || 0);
                    break;
                }
                case "sorting": {
                    const correctOrder = (question.options || [])
                        .map((option, index) => ({
                            index,
                            position: Number(option.correctPosition ?? index),
                        }))
                        .sort((left, right) => left.position - right.position)
                        .map((item) => item.index);

                    isCorrect =
                        Array.isArray(userAnswer) &&
                        userAnswer.length === correctOrder.length &&
                        userAnswer.every(
                            (itemIndex, position) =>
                                itemIndex === correctOrder[position]
                        );
                    break;
                }
            }

            return {
                answered: true,
                isCorrect,
                score: isCorrect ? question.points : 0,
            };
        },

        calculatePartialResult() {
            let totalScore = 0;
            let maxPossibleScore = 0; // Максимум за отвеченные вопросы
            let totalMaxScore = 0; // Общий максимум всех вопросов
            const questionResults = [];

            // Проходим по всем вопросам
            this.selectedTest.questions.forEach(
                (originalQuestion, originalIndex) => {
                    // Всегда добавляем в общий максимум
                    totalMaxScore += originalQuestion.points;

                    const userAnswer =
                        this.userAnswersByOriginalIndex.get(originalIndex);
                    const evaluation = this.evaluateAnswer(
                        originalQuestion,
                        userAnswer,
                        originalIndex
                    );

                    // Если вопрос не отвечен, добавляем как неотвеченный
                    if (!evaluation.answered) {
                        questionResults.push({
                            question: originalQuestion.text,
                            userAnswer: "Не отвечено (время истекло)",
                            correct_answer:
                                this.getCorrectAnswer(originalQuestion),
                            isCorrect: false,
                            score: 0,
                            max_score: originalQuestion.points,
                            originalIndex,
                            answered: false,
                            completed_under_timeout: true,
                        });
                        return; // Не учитываем в набранных баллах
                    }

                    // Добавляем максимальный балл вопроса
                    maxPossibleScore += originalQuestion.points;
                    totalScore += evaluation.score;

                    questionResults.push({
                        question: originalQuestion.text,
                        userAnswer: this.formatUserAnswerForDisplay(
                            originalQuestion,
                            originalIndex,
                            userAnswer
                        ),
                        correct_answer: this.getCorrectAnswer(originalQuestion),
                        isCorrect: evaluation.isCorrect,
                        score: evaluation.score,
                        max_score: originalQuestion.points,
                        originalIndex,
                        answered: true,
                        completed_under_timeout: true,
                    });
                }
            );

            // Теперь считаем процент от общего количества баллов
            const percentage =
                totalMaxScore > 0 ? (totalScore / totalMaxScore) * 100 : 0;

            const grade = this.calculateGrade(percentage);

            const result = {
                test_id: this.selectedTest.id,
                test_title: this.selectedTest.title,
                timestamp: new Date().toISOString(),
                total_score: totalScore,
                max_score: totalMaxScore, // Общий максимум всех вопросов
                answered_max_score: maxPossibleScore, // Максимум только отвеченных
                percentage: Math.round(percentage),
                grade,
                time_spent: this.getElapsedTime(),
                completed_with_timeout: true,
                answered_questions_count: this.getAnsweredQuestionsCount(),
                total_questions_count: this.selectedTest.questions.length,
            };

            result.user_name = this.userName;
            result.attempt_id = this.currentAttemptId;

            result.question_results = questionResults;
            result.user_answers = this.buildSubmissionAnswers();
            result.question_ids = this.selectedTest.questions.map((q) => q.id);

            return result;
        },

        forceFinishTest() {
            // Останавливаем таймер
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = null;
                this.timerActive = false;
            }
            if (this.autoSaveTimer) {
                clearInterval(this.autoSaveTimer);
                this.autoSaveTimer = null;
            }

            // Очищаем сохраненное состояние
            localStorage.removeItem("testProgress");

            // Собираем результат
            const result = this.calculatePartialResult();

            // Отправляем результат
            this.datasend("results", "POST", result).then((response) => {
                const completedResult =
                    this.buildCompletedAttemptResultFromResponse(
                        response,
                        result
                    );

                // Сброс состояния
                this.selectedTest = null;
                this.userName = "";
                this.tempUserName = "";
                this.shuffledOptionsMap.clear();
                this.shuffledPairsMap.clear();
                this.answeredQuestions.clear();
                this.validationError = "";

                // Расчет дополнительной информации для сообщения
                const answeredPercentage =
                    completedResult.total_questions_count > 0
                        ? Math.round(
                              (completedResult.answered_questions_count /
                                  completedResult.total_questions_count) *
                                  100
                          )
                        : 0;

                // Показываем сообщение
                const messageType = this.getMessageTypeByGrade(
                    completedResult.grade
                );

                // Формируем сообщение
                const toastMessage = `
            <div style="text-align: left; line-height: 1.5;">
                <strong>⏰ Время истекло! Тест завершен автоматически.</strong><br>
                Отвечено вопросов: ${
                    completedResult.answered_questions_count
                } из ${
                    completedResult.total_questions_count
                } (${this.formatPercentage(answeredPercentage)})<br>
                Набрано баллов: ${this.formatScore(
                    completedResult.total_score
                )} из ${this.formatScore(completedResult.max_score)} (${
                    this.formatPercentage(completedResult.percentage)
                })<br>
                <strong style="font-size: 1.2em; color: ${this.getGradeColor(
                    completedResult.grade
                )};">
                    Оценка: ${completedResult.grade}
                </strong>
            </div>
        `;

                this.completedAttemptResult = completedResult;
                this.showToast(toastMessage, messageType);
                this.resetTestState();
            });
        },

        buildCompletedAttemptResultFromResponse(response, fallbackResult = null) {
            const serverResult = response?.data || {};
            const sourceResult = fallbackResult || {};

            return {
                ...sourceResult,
                ...serverResult,
                question_results:
                    serverResult.question_results ||
                    sourceResult.question_results ||
                    [],
                testTitle:
                    serverResult.testTitle ||
                    sourceResult.test_title ||
                    this.selectedTest?.title ||
                    "",
                answered_questions_count:
                    sourceResult.answered_questions_count ??
                    this.getAnsweredQuestionsCount(),
                total_questions_count:
                    sourceResult.total_questions_count ??
                    this.selectedTest?.questions?.length ??
                    0,
                showCorrectAnswers:
                    serverResult.showCorrectAnswers === true,
            };
        },

        getMessageTypeByGrade(grade) {
            if (!grade || typeof grade !== "string") {
                return "info";
            }

            // Приводим оценку к нижнему регистру для сравнения
            const gradeLower = grade.toLowerCase().trim();

            // Максимальные оценки
            const excellentGrades = [
                "отлично",
                "отл",
                "5",
                "5/5",
                "a",
                "a+",
                "a++",
                "excellent",
                "превосходно",
                "идеально",
                "100%",
                "max",
            ];

            // Минимальные/неудовлетворительные оценки
            const poorGrades = [
                "неудовлетворительно",
                "неуд",
                "2",
                "2/5",
                "f",
                "e",
                "плохо",
                "очень плохо",
                "0",
                "0%",
                "не сдал",
                "fail",
                "провал",
                "низший балл",
                "минимальный",
            ];

            // Проверяем на максимальную оценку
            if (excellentGrades.some((g) => gradeLower.includes(g))) {
                return "success";
            }

            // Проверяем на низкую оценку
            if (poorGrades.some((g) => gradeLower.includes(g))) {
                return "danger";
            }

            // Все остальные - info
            return "info";
        },
        resetTestState() {
            // Сброс всех основных данных
            this.selectedTest = null;
            this.currentQuestionIndex = 0;
            this.timeLeft = 0;
            this.timer = null;
            this.userName = "";
            this.tempUserName = "";
            this.currentAttemptId = null;

            // Очистка всех перемешанных данных
            this.shuffledQuestions = [];
            this.shuffledOptionsMap.clear();
            this.shuffledPairsMap.clear();

            // Очистка валидации
            this.validationError = "";

            // Очистка отслеживания отвеченных вопросов
            this.answeredQuestions.clear();

            // Очистка временных массивов
            this.multipleChoiceAnswers = [];
            this.matchingAnswers = [];
            this.touchedSortingQuestions.clear();

            // Очистка маппингов
            this.userAnswersByOriginalIndex.clear();
            this.displayedQuestionToOriginal.clear();
            this.originalToDisplayedQuestion.clear();
            if (this.autoSaveTimer) {
                clearInterval(this.autoSaveTimer);
                this.autoSaveTimer = null;
            }
            localStorage.removeItem("testProgress");
            this.savedTestState = null;
            this.restoreAttempted = false;
            this.showFinishConfirm = false;
            this.blockForTest(false);
        },
        closeCompletedAttempt() {
            this.completedAttemptResult = null;
        },

        formatTime(seconds) {
            const mins = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return `${mins}:${secs.toString().padStart(2, "0")}`;
        },
        formatScore(value) {
            const numericValue = Number(value || 0);
            if (!Number.isFinite(numericValue)) {
                return "0";
            }

            return String(Number(numericValue.toFixed(10)));
        },
        formatPercentage(value) {
            return `${this.formatScore(value)}%`;
        },
        formatCompletedAnswer(value) {
            if (value === null || value === undefined || value === "") {
                return "Нет ответа";
            }

            if (Array.isArray(value)) {
                return value.length > 0 ? value.join("; ") : "Нет ответа";
            }

            if (value === true || value === "true") {
                return "Да";
            }

            if (value === false || value === "false") {
                return "Нет";
            }

            return String(value);
        },

        // ВАЛИДАЦИЯ ВОПРОСОВ
        validateCurrentQuestion() {
            this.validationError = "";
            const answer = this.currentUserAnswer;
            const question = this.currentQuestion;

            if (!question) {
                this.validationError = "Вопрос не найден";
                return false;
            }

            let isValid = false;

            switch (question.type) {
                case "single":
                    // Проверяем, что ответ не null, не undefined и не пустая строка
                    const isNumber = typeof answer === "number";
                    const isStringWithValue =
                        typeof answer === "string" && answer.trim() !== "";

                    isValid =
                        answer !== null &&
                        answer !== undefined &&
                        answer !== "" &&
                        (isNumber || isStringWithValue);

                    if (!isValid) {
                        this.validationError =
                            "Пожалуйста, выберите один вариант ответа";
                    }
                    break;

                case "multiple":
                    // Для multiple используем currentMultipleChoiceAnswer напрямую
                    const multipleAnswer = this.currentMultipleChoiceAnswer;

                    // Проверка 1: Это массив
                    if (Array.isArray(multipleAnswer)) {
                        // Проверка 2: Массив не пустой
                        if (multipleAnswer.length > 0) {
                            // Проверка 3: Все элементы валидны (не пустые строки)
                            isValid = multipleAnswer.every(
                                (item) =>
                                    item !== null &&
                                    item !== undefined &&
                                    item.toString().trim() !== ""
                            );

                            // Проверка 4: Все элементы - числа (индексы)
                            if (isValid) {
                                isValid = multipleAnswer.every(
                                    (item) =>
                                        typeof Number(item) === "number" &&
                                        !isNaN(Number(item))
                                );
                            }
                        } else {
                            isValid = false; // Пустой массив
                        }
                    } else {
                        isValid = false; // Не массив
                    }

                    if (!isValid) {
                        this.validationError =
                            "Пожалуйста, выберите хотя бы один вариант ответа";
                    }
                    break;

                case "truefalse":
                    isValid = answer == "true" || answer == "false";
                    if (!isValid) {
                        this.validationError =
                            "Пожалуйста, выберите Да или Нет";
                    }
                    break;
                case "sorting":
                    isValid =
                        this.touchedSortingQuestions.has(
                            this.currentOriginalIndex
                        ) &&
                        Array.isArray(answer) &&
                        answer.length === (question.options?.length || 0);

                    // ДОПОЛНИТЕЛЬНАЯ ПРОВЕРКА: все элементы должны быть уникальны
                    if (isValid) {
                        const uniqueSet = new Set(answer);
                        isValid = uniqueSet.size === answer.length;

                        // Проверяем, что все индексы в допустимом диапазоне
                        if (isValid) {
                            const maxIndex = question.options.length - 1;
                            isValid = answer.every(
                                (itemId) => itemId >= 0 && itemId <= maxIndex
                            );
                        }
                    }

                    if (!isValid) {
                        this.validationError =
                            "Пожалуйста, расположите все элементы в правильном порядке";
                    }
                    break;

                case "text":
                    isValid =
                        answer !== null &&
                        answer !== undefined &&
                        answer.toString().trim() !== "";

                    if (!isValid) {
                        this.validationError = "Пожалуйста, введите ваш ответ";
                    }
                    break;

                case "matching":
                    if (question.options) {
                        if (Array.isArray(answer)) {
                            // Основная проверка - что массив имеет правильную длину
                            // и все элементы не пустые
                            isValid = answer.length === question.options.length;

                            if (isValid) {
                                // Проверяем, что все элементы заполнены
                                isValid = answer.every((item) => {
                                    return (
                                        item !== null &&
                                        item !== undefined &&
                                        item.toString().trim() !== ""
                                    );
                                });
                            }

                            // Дополнительная проверка для перемешанных вариантов
                            if (isValid) {
                                const matchingData = this.shuffledPairsMap.get(
                                    this.currentQuestionIndex
                                );
                                if (matchingData && matchingData.rightOptions) {
                                    // Для перемешанных вариантов проверяем,
                                    // что выбранные значения есть в доступных вариантах
                                    isValid = answer.every((item) => {
                                        return matchingData.rightOptions.includes(
                                            item
                                        );
                                    });
                                }
                            }
                        }
                    }
                    if (!isValid) {
                        this.validationError =
                            "Пожалуйста, выберите соответствие для каждого элемента";
                    }
                    break;

                default:
                    this.validationError = "Неизвестный тип вопроса";
                    break;
            }

            // Обновляем статус отвеченности
            const displayedIndex = this.currentQuestionIndex;
            if (isValid) {
                this.answeredQuestions.add(displayedIndex);
            } else {
                this.answeredQuestions.delete(displayedIndex);
            }

            return isValid;
        },

        validateAndNextQuestion() {
            if (this.validateCurrentQuestion()) {
                this.nextQuestion();
            }
        },
        validateAllQuestions() {
            // Проверяем все вопросы по их отображаемым индексам
            for (
                let displayedIndex = 0;
                displayedIndex < this.shuffledQuestions.length;
                displayedIndex++
            ) {
                const question = this.shuffledQuestions[displayedIndex];
                const originalIndex =
                    question.originalIndex !== undefined
                        ? question.originalIndex
                        : displayedIndex;

                const answer =
                    this.userAnswersByOriginalIndex.get(originalIndex);

                let isValid = false;

                switch (question.type) {
                    case "single":
                        isValid =
                            answer !== "" &&
                            answer !== null &&
                            answer !== undefined;
                        break;
                    case "truefalse":
                        isValid = answer === "true" || answer === "false";
                        break;
                    case "multiple":
                        // Проверка, что выбрано хотя бы один вариант
                        isValid = Array.isArray(answer) && answer.length > 0;

                        // Дополнительная проверка валидности выбранных значений
                        if (
                            isValid &&
                            answer.some(
                                (item) =>
                                    item === null ||
                                    item === undefined ||
                                    item === ""
                            )
                        ) {
                            isValid = false;
                        }
                        break;
                    case "sorting":
                        // ОБНОВЛЕННАЯ ПРОВЕРКА ДЛЯ СОРТИРОВКИ
                        if (
                            this.touchedSortingQuestions.has(originalIndex) &&
                            Array.isArray(answer) &&
                            question.options
                        ) {
                            isValid = answer.length === question.options.length;

                            // Проверяем уникальность
                            if (isValid) {
                                const uniqueSet = new Set(answer);
                                isValid = uniqueSet.size === answer.length;

                                // Проверяем допустимость индексов
                                if (isValid) {
                                    const maxIndex =
                                        question.options.length - 1;
                                    isValid = answer.every(
                                        (itemId) =>
                                            itemId >= 0 && itemId <= maxIndex
                                    );
                                }
                            }
                        }
                        break;
                    case "text":
                        // Проверка заполненности текстового поля
                        isValid =
                            answer !== null &&
                            answer !== undefined &&
                            answer.toString().trim() !== "";
                        break;
                    case "matching":
                        if (Array.isArray(answer) && question.options) {
                            // Упрощенная проверка - просто проверяем, что все элементы не пустые
                            isValid =
                                answer.length === question.options.length &&
                                answer.every(
                                    (item) =>
                                        item !== null &&
                                        item !== undefined &&
                                        item.toString().trim() !== ""
                                );
                        }
                        break;
                }

                if (!isValid) {
                    return {
                        isValid: false,
                        questionIndex: displayedIndex, // Возвращаем отображаемый индекс
                    };
                }
            }

            return { isValid: true };
        },

        validateAndFinishTest() {
            // Проверяем текущий вопрос
            if (this.timeLeft <= 0) {
                this.forceFinishTest();
                return;
            }
            if (!this.validateCurrentQuestion()) {
                return;
            }

            // Проверяем все вопросы
            const validationResult = this.validateAllQuestions();
            if (!validationResult.isValid) {
                // Переключаемся на первый неотвеченный вопрос
                this.currentQuestionIndex = validationResult.questionIndex;
                this.validationError = `Вопрос ${
                    validationResult.questionIndex + 1
                } не отвечен. Пожалуйста, ответьте на него`;

                return;
            }

            // Если все вопросы отвечены, просим подтвердить отправку
            this.openFinishConfirm();
        },

        clearValidationError() {
            this.validationError = "";
        },
        openFinishConfirm() {
            this.showFinishConfirm = true;
        },
        closeFinishConfirm() {
            this.showFinishConfirm = false;
        },
        confirmFinishTest() {
            this.showFinishConfirm = false;
            this.finishTest();
        },

        nextQuestion() {
            if (this.timeLeft <= 0) {
                return;
            }
            if (
                this.currentQuestionIndex <
                this.selectedTest.questions.length - 1
            ) {
                this.currentQuestionIndex++;
                this.validationError = "";
                this.initializeQuestion();
                this.saveTestState();
            }
        },

        previousQuestion() {
            if (this.timeLeft <= 0) {
                return;
            }
            if (this.currentQuestionIndex > 0) {
                this.currentQuestionIndex--;
                this.validationError = "";
                this.initializeQuestion();
                this.saveTestState(); // Сохраняем состояние
            }
        },

        goToQuestion(displayIndex) {
            if (!this.canJumpBetweenQuestions) {
                return;
            }

            if (
                displayIndex >= 0 &&
                displayIndex < this.selectedTest.questions.length
            ) {
                this.currentQuestionIndex = displayIndex;
                this.validationError = "";
                this.initializeQuestion();
                this.saveTestState(); // Сохраняем состояние
            }
        },

        finishTest() {
            this.showFinishConfirm = false;
            clearInterval(this.timer);

            if (this.autoSaveTimer) {
                clearInterval(this.autoSaveTimer);
                this.autoSaveTimer = null;
            }
            localStorage.removeItem("testProgress");
            const result = this.calculateResult();
            this.datasend("results", "POST", result).then((response) => {
                const completedResult =
                    this.buildCompletedAttemptResultFromResponse(
                        response,
                        result
                    );
                this.saveCompletedAttempt(this.selectedTest?.id, this.userName);
                this.completedAttemptResult = completedResult;
                const messageType = this.getMessageTypeByGrade(
                    completedResult.grade
                );

                const toastMessage = `
            <div style="text-align: left; line-height: 1.5;">
                <strong>✅ Тест завершен успешно!</strong><br>
                Набрано баллов: ${this.formatScore(
                    completedResult.total_score
                )} из ${this.formatScore(completedResult.max_score)} (${
                    this.formatPercentage(completedResult.percentage)
                })<br>
                <strong style="font-size: 1.2em; color: ${this.getGradeColor(
                    completedResult.grade
                )};">
                    Оценка: ${completedResult.grade}
                </strong>
            </div>
        `;

                this.showToast(toastMessage, messageType);

                this.resetTestState();
            });
        },
        getGradeColor(grade) {
            if (!grade || typeof grade !== "string") {
                return "#6c757d"; // серый по умолчанию
            }

            const gradeLower = grade.toLowerCase().trim();

            // Максимальные оценки - зеленый
            const excellentGrades = [
                "отлично",
                "отл",
                "5",
                "5/5",
                "a",
                "a+",
                "a++",
                "excellent",
                "превосходно",
                "идеально",
                "100%",
                "max",
            ];

            // Минимальные/неудовлетворительные оценки - красный
            const poorGrades = [
                "неудовлетворительно",
                "неуд",
                "2",
                "2/5",
                "f",
                "e",
                "плохо",
                "очень плохо",
                "0",
                "0%",
                "не сдал",
                "fail",
                "провал",
                "низший балл",
                "минимальный",
            ];

            // Средние/хорошие оценки - синий/оранжевый
            const goodGrades = [
                "хорошо",
                "хор",
                "4",
                "4/5",
                "b",
                "c",
                "c+",
                "b+",
                "good",
                "удовлетворительно",
                "уд",
                "3",
                "3/5",
                "d",
            ];

            if (excellentGrades.some((g) => gradeLower.includes(g))) {
                return "#198754"; // зеленый
            }

            if (poorGrades.some((g) => gradeLower.includes(g))) {
                return "#dc3545"; // красный
            }

            if (goodGrades.some((g) => gradeLower.includes(g))) {
                return "#0dcaf0"; // голубой для хороших оценок
            }

            return "#6c757d"; // серый по умолчанию
        },

        calculateResult() {
            let totalScore = 0;
            let max_score = 0;
            const questionResults = [];

            // Проходим по всем вопросам в их оригинальном порядке
            this.selectedTest.questions.forEach(
                (originalQuestion, originalIndex) => {
                    max_score += originalQuestion.points;

                    // Находим отображаемый индекс для этого вопроса
                    const displayedIndex =
                        this.originalToDisplayedQuestion.get(originalIndex);
                    const question =
                        displayedIndex !== undefined
                            ? this.shuffledQuestions[displayedIndex]
                            : originalQuestion;

                    const userAnswer =
                        this.userAnswersByOriginalIndex.get(originalIndex);
                    const evaluation = this.evaluateAnswer(
                        question,
                        userAnswer,
                        originalIndex
                    );

                    totalScore += evaluation.score;
                    questionResults.push({
                        question: originalQuestion.text,
                        userAnswer: this.formatUserAnswerForDisplay(
                            originalQuestion,
                            originalIndex,
                            userAnswer
                        ),
                        correct_answer: this.getCorrectAnswer(originalQuestion),
                        isCorrect: evaluation.isCorrect,
                        score: evaluation.score,
                        max_score: originalQuestion.points,
                        originalIndex,
                        wasShuffled:
                            this.selectedTest.settings.shuffleQuestions,
                        displayedIndex:
                            displayedIndex !== undefined
                                ? displayedIndex
                                : originalIndex,
                    });
                }
            );

            const percentage =
                max_score > 0 ? (totalScore / max_score) * 100 : 0;
            const grade = this.calculateGrade(percentage);

            const result = {
                test_id: this.selectedTest.id,
                test_title: this.selectedTest.title,
                timestamp: new Date().toISOString(),
                total_score: totalScore,
                max_score: max_score,
                percentage: Math.round(percentage),
                grade,
                time_spent: this.getElapsedTime(),
                completed_with_timeout: false,
                answered_questions_count: this.getAnsweredQuestionsCount(),
                total_questions_count: this.selectedTest.questions.length,
            };

            result.user_name = this.userName;
            result.attempt_id = this.currentAttemptId;

            result.question_results = questionResults;
            result.user_answers = this.buildSubmissionAnswers();
            result.question_ids = this.selectedTest.questions.map((q) => q.id);

            return result;
        },
        formatUserAnswerForDisplay(
            originalQuestion,
            originalIndex,
            userAnswer
        ) {
            if (
                userAnswer === undefined ||
                userAnswer === null ||
                userAnswer === ""
            ) {
                return "";
            }

            const displayedIndex =
                this.originalToDisplayedQuestion.get(originalIndex);

            switch (originalQuestion.type) {
                case "single":
                    if (userAnswer === "") return "";

                    const displayedAnswerIndex = Number(userAnswer);

                    // Если варианты были перемешаны, нужно найти текст ответа
                    if (this.shuffledOptionsMap.has(displayedIndex)) {
                        const shuffledOptions =
                            this.shuffledOptionsMap.get(displayedIndex);
                        const selectedOption = shuffledOptions.find(
                            (opt) => opt.originalIndex === displayedAnswerIndex
                        );
                        return selectedOption
                            ? selectedOption.text
                            : `Вариант ${displayedAnswerIndex + 1}`;
                    } else {
                        // Если не перемешаны
                        return (
                            originalQuestion.options[displayedAnswerIndex]
                                ?.text || `Вариант ${displayedAnswerIndex + 1}`
                        );
                    }

                case "multiple":
                    if (!Array.isArray(userAnswer) || userAnswer.length === 0)
                        return "";

                    const answerTexts = userAnswer.map((answerIndex) => {
                        const index = Number(answerIndex);

                        if (this.shuffledOptionsMap.has(displayedIndex)) {
                            const shuffledOptions =
                                this.shuffledOptionsMap.get(displayedIndex);
                            const selectedOption = shuffledOptions.find(
                                (opt) => opt.originalIndex === index
                            );
                            return selectedOption
                                ? selectedOption.text
                                : `Вариант ${index + 1}`;
                        } else {
                            return (
                                originalQuestion.options[index]?.text ||
                                `Вариант ${index + 1}`
                            );
                        }
                    });

                    return answerTexts.join(", ");

                case "sorting":
                    if (!Array.isArray(userAnswer) || userAnswer.length === 0) {
                        return "";
                    }

                    // Получаем текст элементов
                    const sortedItemsText = userAnswer.map((itemId, index) => {
                        const item = originalQuestion.options?.[itemId];
                        // Исправлено: получаем текст из правильного поля объекта
                        const itemText =
                            item?.text ||
                            item?.content ||
                            item?.title ||
                            item?.name ||
                            `Элемент ${itemId + 1}`;
                        return `${index + 1}. ${itemText}`;
                    });

                    // Единый формат: перечисление позиций и текстов
                    return sortedItemsText.join("; ");

                case "truefalse":
                    return userAnswer == "true" ? "Да" : "Нет";

                case "text":
                    return userAnswer.toString();

                case "matching":
                    if (!Array.isArray(userAnswer) || userAnswer.length === 0)
                        return "";

                    const matchingData =
                        this.shuffledPairsMap.get(displayedIndex);
                    const pairs =
                        matchingData?.options || originalQuestion.options || [];

                    const formattedPairs = userAnswer.map(
                        (rightAnswer, idx) => {
                            const leftText =
                                pairs[idx]?.left || `Элемент ${idx + 1}`;
                            // Исправлено: проверяем, является ли rightAnswer объектом
                            const rightText =
                                typeof rightAnswer === "object"
                                    ? rightAnswer.text ||
                                      rightAnswer.content ||
                                      rightAnswer.title ||
                                      rightAnswer.name ||
                                      "Не выбрано"
                                    : String(rightAnswer || "Не выбрано");
                            return `${leftText} → ${rightText}`;
                        }
                    );

                    // Единый формат: перечисление сопоставлений через точку с запятой
                    return formattedPairs.join("; ");

                default:
                    return userAnswer.toString();
            }
        },
        getCorrectAnswer(originalQuestion) {
            if (!originalQuestion) return "";

            switch (originalQuestion.type) {
                case "single":
                    const correctOption = originalQuestion.options?.find(
                        (opt) => opt.correct === true
                    );
                    return correctOption ? correctOption.text : "";
                case "multiple":
                    return (
                        originalQuestion.options
                            ?.filter((opt) => opt.correct === true)
                            ?.map((opt) => opt.text) || []
                    );
                case "truefalse":
                    if (typeof originalQuestion.options === "string") {
                        return originalQuestion.options == "true"
                            ? "Да"
                            : "Нет";
                    }
                    if (Array.isArray(originalQuestion.options)) {
                        return originalQuestion.options[0] == "true"
                            ? "Да"
                            : "Нет";
                    }
                    return originalQuestion.options == "true" ? "Да" : "Нет";
                case "text":
                    return originalQuestion.options || [];
                case "matching":
                    if (!originalQuestion.options) return [];

                    // Единый формат для сопоставления: список пар через точку с запятой
                    const matchingPairs = originalQuestion.options.map(
                        (pair) => {
                            return `${pair.left} → ${pair.right}`;
                        }
                    );

                    return matchingPairs.join("; ");
                case "sorting":
                    if (!originalQuestion.options) return [];

                    // Получаем правильный порядок из correctPosition
                    const positionMap = new Map();
                    originalQuestion.options.forEach((opt, index) => {
                        positionMap.set(index, opt.correctPosition || index);
                    });

                    // Сортируем по correctPosition
                    const sortedByPosition = [
                        ...originalQuestion.options.keys(),
                    ].sort((a, b) => {
                        const posA = positionMap.get(a);
                        const posB = positionMap.get(b);
                        return posA - posB;
                    });

                    // Формируем текст правильного порядка
                    const correctOrderText = sortedByPosition.map(
                        (originalIndex, position) => {
                            const item =
                                originalQuestion.options[originalIndex];
                            const itemText =
                                item?.text || `Элемент ${originalIndex + 1}`;
                            return `${position + 1}. ${itemText}`;
                        }
                    );

                    return correctOrderText.join("; ");
                default:
                    return "";
            }
        },

        calculateGrade(percentage) {
            if (
                !this.selectedTest.grading ||
                !Array.isArray(this.selectedTest.grading)
            ) {
                return "Не оценено";
            }

            const gradeSystem = this.selectedTest.grading;

            // Сортируем по minScore для надежности
            const sortedGrades = [...gradeSystem].sort(
                (a, b) => b.minScore - a.minScore
            );

            // Находим первую оценку, для которой процент >= minScore
            const grade = sortedGrades.find((g) => percentage >= g.minScore);

            return grade ? grade.grade : "Не оценено";
        },
        getSortingItemText(itemId) {
            if (!this.currentQuestion?.options?.[itemId]) {
                return `Элемент ${itemId + 1}`;
            }

            const item = this.currentQuestion.options[itemId];
            return item.text || item.title || item.name || `${itemId + 1}`;
        },

        handleVisibilityChange() {
            if (document.hidden) {
                // Запоминаем время ухода
                this.lastHiddenTime = Date.now();
            } else if (this.lastHiddenTime && this.selectedTest && this.timerActive) {
                // При возвращении корректируем время только если таймер активен
                const timeHidden = Date.now() - this.lastHiddenTime;
                // Обязательно сбрасываем, иначе повторные события «visible» без нового «hidden»
                // будут снова вычитать прошедшее время и обнулят таймер.
                this.lastHiddenTime = null;

                this.timeLeft = Math.max(
                    0,
                    this.timeLeft - Math.floor(timeHidden / 1000)
                );

                if (this.timeLeft <= 0) {
                    this.forceFinishTest();
                }
            }
        },
    },
    beforeUnmount() {
        document.removeEventListener(
            "visibilitychange",
            this.handleVisibilityChange
        );
        document.removeEventListener("keydown", this.handleKeydown);
        window.removeEventListener("beforeunload", this.handleBeforeUnload);
        if (this.timer) {
            clearInterval(this.timer);
            this.timer = null;
            this.timerActive = false;
        }
        if (this.autoSaveTimer) {
            clearInterval(this.autoSaveTimer);
            this.autoSaveTimer = null;
        }
        if (this.serverTimeTimer) {
            clearInterval(this.serverTimeTimer);
            this.serverTimeTimer = null;
        }

        // Сохраняем при размонтировании компонента
        if (this.selectedTest && this.userName) {
            this.saveTestState();
        }
    },
};
</script>
<style scoped>
.test-card {
    cursor: pointer;
}

.test-card:hover {
    border-color: #0d6efd;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.test-card.test-unavailable {
    cursor: not-allowed;
}

.timer-warning {
    animation: pulse 1s infinite;
}

@keyframes pulse {
    0% {
        opacity: 1;
    }
    50% {
        opacity: 0.7;
    }
    100% {
        opacity: 1;
    }
}

.user-name-section {
    max-width: 500px;
    margin: 0 auto;
}

.form-check {
    transition: all 0.3s ease;
}

.form-check:hover {
    background-color: #f8f9fa;
    border-color: #0d6efd;
}

/* Стили для валидации */
.required-question {
    border-left: 4px solid #dc3545 !important;
}

.answered-question {
    border-left: 4px solid #28a745 !important;
}

.question-navigation {
    border-radius: 16px;
}

.question-number-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(42px, 1fr));
    gap: 0.5rem;
}

.question-number-button {
    min-height: 42px;
    border: 1px solid #d0d7de;
    border-radius: 10px;
    background: #fff;
    font-weight: 600;
    transition:
        transform 0.15s ease,
        border-color 0.15s ease,
        background-color 0.15s ease,
        color 0.15s ease;
}

.question-number-button.current {
    background: #0d6efd;
    border-color: #0d6efd;
    color: #fff;
}

.question-number-button.answered:not(.current) {
    background: #eaf7ee;
    border-color: #198754;
    color: #146c43;
}

.question-number-button.unanswered:not(.current) {
    background: #fff5f5;
    border-color: #dc3545;
    color: #b02a37;
}

.question-number-button:hover:not(:disabled) {
    transform: translateY(-1px);
    border-color: #0d6efd;
}

.question-number-button:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.btn-primary {
    min-width: 120px;
}

.btn-success {
    min-width: 150px;
}
.timer.expired {
    background-color: #dc3545 !important;
    color: white !important;
    animation: pulse 0.5s infinite;
}
.sorting-area {
    min-height: 200px;
    padding: 15px;
    background-color: #f8f9fa;
    border-radius: 8px;
    border: 2px dashed #dee2e6;
}

.sorting-item {
    background-color: white;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    cursor: move;
}

.sorting-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

.sorting-item.dragging {
    opacity: 0.5;
    border: 2px dashed #0d6efd;
}

.drag-handle {
    cursor: grab;
}

.drag-handle:active {
    cursor: grabbing;
}

.position-badge {
    min-width: 40px;
    text-align: center;
}
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(0, 0, 0, 0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1050;
}

.restore-dialog {
    max-width: 500px;
    width: 90%;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-50px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>
