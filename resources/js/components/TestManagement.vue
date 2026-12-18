<template>
    <div class="test-management">
        <!-- Уведомление об ошибке -->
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

        <div
            class="d-flex justify-content-between align-items-center mb-4 mt-2"
        >
            <div>
                <button
                    @click="showImportModal"
                    class="btn btn-success me-2 text-white"
                >
                    <i class="bi bi-upload"></i> Импорт теста
                </button>
                <button @click="editTest(null)" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Создать новый тест
                </button>
            </div>
        </div>

        <div v-if="tests.length === 0" class="alert alert-info text-center">
            <i class="bi bi-info-circle"></i> Нет созданных тестов. Создайте
            первый тест!
        </div>

        <div v-else class="row">
            <div
                v-for="test in tests"
                :key="test.id"
                class="col-md-12 col-lg-12 mt-4"
            >
                <div class="test-management-card card h-100">
                    <div
                        class="card-header bg-light d-flex justify-content-between align-items-center"
                    >
                        <h6 class="mb-0 text-truncate" :title="test.title">
                            {{ test.title }}
                        </h6>
                        <span class="badge bg-secondary">{{
                            test.questions.length
                        }}</span>
                    </div>

                    <div class="card-body">
                        <p
                            class="card-text text-muted small"
                            :title="test.description"
                        >
                            {{ test.description || "Описание отсутствует" }}
                        </p>

                        <div class="test-meta mb-3">
                            <div class="row text-center">
                                <div class="col-4">
                                    <small class="text-muted">Время</small>
                                    <div class="fw-bold">
                                        {{ test.timeLimit }} мин
                                    </div>
                                </div>
                                <div class="col-4">
                                    <small class="text-muted">Баллы</small>
                                    <div class="fw-bold">
                                        {{ formatScore(getTotalPoints(test)) }}
                                    </div>
                                </div>
                                <div class="col-4">
                                    <small class="text-muted">Вопросы</small>
                                    <div class="fw-bold">
                                        {{ test.questions.length }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="test-settings mb-3">
                            <div
                                v-if="test.settings.shuffleQuestions"
                                class="badge bg-primary me-1 mb-1"
                            >
                                <i class="bi bi-shuffle"></i> Вопросы
                            </div>
                            <div
                                v-if="test.settings.shuffleAnswers"
                                class="badge bg-success me-1 mb-1"
                            >
                                <i class="bi bi-shuffle"></i> Ответы
                            </div>
                            <div
                                :class="[
                                    'badge',
                                    getTestAvailability(test).available
                                        ? 'bg-success'
                                        : 'bg-danger',
                                    'me-1 mb-1',
                                ]"
                            >
                                <i class="bi bi-calendar-check"></i>
                                {{
                                    getTestAvailability(test).available
                                        ? "Доступен"
                                        : "Недоступен"
                                }}
                            </div>
                            <div class="badge bg-secondary me-1 mb-1">
                                {{ getQuestionTypesCount(test) }} типов
                            </div>
                        </div>

                        <div class="test-stats small text-muted">
                            <div>
                                Создан:
                                {{ formatDate(test.created_at || test.id) }}
                            </div>
                            <div>
                                Время прохождения: ~{{
                                    calculateTestDuration(test)
                                }}
                                мин
                            </div>
                            <div>
                                Доступность:
                                {{ getTestAvailabilityWindow(test) }}
                            </div>
                            <div
                                v-if="!getTestAvailability(test).available"
                                class="text-danger"
                            >
                                {{ getTestAvailability(test).message }}
                            </div>
                        </div>
                    </div>

                    <div class="card-footer">
                        <div class="btn-group w-100">
                            <button
                                @click="editTest(test.id)"
                                class="btn btn-outline-primary btn-sm"
                            >
                                <i class="bi bi-pencil"></i> Редактировать
                            </button>
                            <button
                                @click="showExportModal(test)"
                                class="btn btn-outline-success btn-sm"
                            >
                                <i class="bi bi-download"></i> Экспорт
                            </button>
                            <button
                                @click="confirmDelete(test)"
                                class="btn btn-outline-danger btn-sm"
                            >
                                <i class="bi bi-trash"></i> Удалить
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Модальное окно экспорта -->
        <div class="modal fade" id="exportModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="bi bi-download"></i> Экспорт теста
                        </h5>
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                        ></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-3">
                            Выберите формат для экспорта теста "
                            <strong>{{ currentExportTest?.title }}</strong
                            >":
                        </p>

                        <div class="list-group">
                            <!-- JSON формат -->
                            <button
                                @click="exportJson"
                                class="list-group-item list-group-item-action d-flex align-items-center"
                            >
                                <div class="me-3">
                                    <i
                                        class="bi bi-file-code fs-4 text-primary"
                                    ></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fw-bold">JSON формат</div>
                                    <small class="text-muted">
                                        Для импорта обратно в систему или обмена
                                        между системами
                                    </small>
                                </div>
                                <div>
                                    <i class="bi bi-chevron-right"></i>
                                </div>
                            </button>

                            <!-- Word формат -->
                            <button
                                @click="exportWord"
                                class="list-group-item list-group-item-action d-flex align-items-center"
                            >
                                <div class="me-3">
                                    <i
                                        class="bi bi-file-word fs-4 text-info"
                                    ></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fw-bold">Microsoft Word</div>
                                    <small class="text-muted">
                                        Для печати, редактирования в Word или
                                        отправки преподавателям
                                    </small>
                                </div>
                                <div>
                                    <i class="bi bi-chevron-right"></i>
                                </div>
                            </button>
                        </div>

                        <!-- Выбор типа экспорта Word -->
                        <div v-if="showWordOptions" class="mt-4">
                            <h6 class="mb-3">Настройки экспорта Word:</h6>
                            <div class="form-check mb-2">
                                <input
                                    v-model="wordExportType"
                                    class="form-check-input"
                                    type="radio"
                                    id="withAnswers"
                                    value="withAnswers"
                                />
                                <label
                                    class="form-check-label"
                                    for="withAnswers"
                                >
                                    <strong>С правильными ответами</strong>
                                    <div class="form-text">
                                        Правильные ответы будут выделены
                                        <strong>жирным</strong> шрифтом в самом
                                        вопросе
                                    </div>
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input
                                    v-model="wordExportType"
                                    class="form-check-input"
                                    type="radio"
                                    id="withoutAnswers"
                                    value="withoutAnswers"
                                />
                                <label
                                    class="form-check-label"
                                    for="withoutAnswers"
                                >
                                    <strong>Без правильных ответов</strong>
                                    <div class="form-text">
                                        Версия для студентов (правильные ответы
                                        скрыты)
                                    </div>
                                </label>
                            </div>
                            <div class="form-check">
                                <input
                                    v-model="wordExportType"
                                    class="form-check-input"
                                    type="radio"
                                    id="separateAnswers"
                                    value="separateAnswers"
                                />
                                <label
                                    class="form-check-label"
                                    for="separateAnswers"
                                >
                                    <strong
                                        >С ответами на отдельной
                                        странице</strong
                                    >
                                    <div class="text-warning small">
                                        <i
                                            class="bi bi-exclamation-triangle"
                                        ></i>
                                        Только для преподавателей!
                                    </div>
                                </label>
                            </div>

                            <!-- Кнопка подтверждения экспорта Word -->
                            <div class="d-flex gap-2 mt-4">
                                <button
                                    @click="performWordExport"
                                    class="btn btn-primary flex-grow-1"
                                >
                                    <i class="bi bi-download me-2"></i>
                                    Экспортировать в Word
                                </button>
                            </div>
                        </div>

                        <!-- Информация о тесте -->
                        <div
                            class="card mt-4"
                            :class="{ 'mt-3': !showWordOptions }"
                        >
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <small class="text-muted"
                                            >Вопросов:</small
                                        >
                                        <div class="fw-bold">
                                            {{
                                                currentExportTest?.questions
                                                    ?.length || 0
                                            }}
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted"
                                            >Баллов:</small
                                        >
                                        <div class="fw-bold">
                                            {{
                                                currentExportTest
                                                    ? getTotalPoints(
                                                          currentExportTest
                                                      )
                                                    : 0
                                            }}
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-2">
                                    <div class="col-6">
                                        <small class="text-muted">Время:</small>
                                        <div class="fw-bold">
                                            {{
                                                currentExportTest?.timeLimit ||
                                                0
                                            }}
                                            минут
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted"
                                            >Типов вопросов:</small
                                        >
                                        <div class="fw-bold">
                                            {{
                                                currentExportTest
                                                    ? getQuestionTypesCount(
                                                          currentExportTest
                                                      )
                                                    : 0
                                            }}
                                        </div>
                                    </div>
                                </div>
                            </div>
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
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="importModal" tabindex="-1">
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
                        <!-- Выбор формата файла -->
                        <div class="mb-3">
                            <label class="form-label"
                                >Выберите формат импорта:</label
                            >
                            <div class="form-check">
                                <input
                                    v-model="importFormat"
                                    type="radio"
                                    value="json"
                                    class="form-check-input"
                                    id="formatJson"
                                />
                                <label
                                    class="form-check-label"
                                    for="formatJson"
                                >
                                    JSON формат (система тестирования)
                                </label>
                            </div>
                            <div class="form-check">
                                <input
                                    v-model="importFormat"
                                    type="radio"
                                    value="xml"
                                    class="form-check-input"
                                    id="formatXml"
                                />
                                <label class="form-check-label" for="formatXml">
                                    Moodle XML формат
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label"
                                >Выберите файл теста:</label
                            >
                            <input
                                type="file"
                                ref="fileInput"
                                @change="handleFileSelect"
                                :accept="
                                    importFormat === 'json'
                                        ? '.json,application/json'
                                        : '.xml,text/xml'
                                "
                                class="form-control"
                            />
                            <div class="form-text">
                                <span v-if="importFormat === 'json'">
                                    Выберите файл теста в формате JSON, который
                                    был экспортирован из системы
                                </span>
                                <span v-if="importFormat === 'xml'">
                                    Выберите файл теста в формате Moodle XML
                                </span>
                            </div>
                        </div>

                        <!-- Предпросмотр теста -->
                        <div v-if="importPreview" class="import-preview card">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">Предпросмотр теста</h6>
                                <small class="text-muted"
                                    >Формат:
                                    {{ importFormat.toUpperCase() }}</small
                                >
                            </div>
                            <div class="card-body">
                                <div class="mb-2">
                                    <strong>Название:</strong>
                                    {{ importPreview.title || "Не указано" }}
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
                                    {{ importPreview.timeLimit || 60 }} минут
                                </div>
                                <div class="mb-2">
                                    <strong>Всего баллов:</strong>
                                    {{ formatScore(getTotalPoints(importPreview)) }}
                                </div>
                                <div class="mb-2">
                                    <strong>Типы вопросов:</strong>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        <span
                                            v-for="type in getUniqueQuestionTypes(
                                                importPreview
                                            )"
                                            :key="type"
                                            class="badge bg-secondary"
                                        >
                                            {{ type }}
                                        </span>
                                    </div>
                                </div>
                                <div v-if="importPreview.settings" class="mb-2">
                                    <strong>Настройки:</strong>
                                    <span class="badge bg-info ms-1">Имя</span>
                                    <span
                                        v-if="
                                            importPreview.settings
                                                .shuffleQuestions
                                        "
                                        class="badge bg-primary ms-1"
                                        >Перемеш. вопросы</span
                                    >
                                    <span
                                        v-if="
                                            importPreview.settings
                                                .shuffleAnswers
                                        "
                                        class="badge bg-success ms-1"
                                        >Перемеш. ответы</span
                                    >
                                </div>

                                <!-- Детальная информация о вопросах -->
                                <div
                                    v-if="
                                        importPreview.questions &&
                                        importPreview.questions.length > 0
                                    "
                                    class="mt-3"
                                >
                                    <h6 class="mb-2">Детали вопросов:</h6>
                                    <div
                                        class="accordion"
                                        id="questionPreviewAccordion"
                                    >
                                        <div
                                            class="accordion-item"
                                            v-for="(
                                                question, idx
                                            ) in importPreview.questions.slice(
                                                0,
                                                5
                                            )"
                                            :key="question.id"
                                        >
                                            <h2 class="accordion-header">
                                                <button
                                                    class="accordion-button collapsed"
                                                    type="button"
                                                    data-bs-toggle="collapse"
                                                    :data-bs-target="
                                                        '#questionPreview' + idx
                                                    "
                                                >
                                                    Вопрос {{ idx + 1 }}:
                                                    {{ typeMap[question.type] }}
                                                    ({{ formatScore(question.points) }}
                                                    баллов)
                                                </button>
                                            </h2>
                                            <div
                                                :id="'questionPreview' + idx"
                                                class="accordion-collapse collapse"
                                                data-bs-parent="#questionPreviewAccordion"
                                            >
                                                <div class="accordion-body">
                                                    <div
                                                        v-html="
                                                            question.text.substring(
                                                                0,
                                                                200
                                                            ) +
                                                            (question.text
                                                                .length > 200
                                                                ? '...'
                                                                : '')
                                                        "
                                                    ></div>
                                                    <div
                                                        v-if="question.answers"
                                                        class="mt-2"
                                                    >
                                                        <small
                                                            class="text-muted"
                                                            >Вариантов ответов:
                                                            {{
                                                                question.answers
                                                                    .length
                                                            }}</small
                                                        >
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div
                                            v-if="
                                                importPreview.questions.length >
                                                5
                                            "
                                            class="text-center mt-2"
                                        >
                                            <small class="text-muted"
                                                >... и еще
                                                {{
                                                    importPreview.questions
                                                        .length - 5
                                                }}
                                                вопросов</small
                                            >
                                        </div>
                                    </div>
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
                            @click="importTest"
                            :disabled="!importPreview"
                        >
                            <i class="bi bi-check-circle"></i>
                            Импортировать тест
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
    exportTestToWord,
    exportTestToWordWithoutAnswers,
    exportTestToWordWithSeparateAnswers,
} from "@/utils/exportToWord";
import {
    getAvailabilityWindowText,
    getTestAvailability,
} from "@/utils/testAvailability";

export default {
    name: "TestManagement",
    props: ["datasend", "showToast", "changeCurrentView"],

    emits: ["error"],
    data() {
        return {
            importPreview: null,
            importErrors: [],
            selectedFile: null,
            error: "",
            tests: [],
            serverNowMs: Date.now(),
            serverTimeOffsetMs: 0,
            serverTimeTimer: null,
            currentExportTest: null, // Текущий тест для экспорта
            showWordOptions: false, // Показывать ли опции Word
            wordExportType: "withAnswers", // Тип экспорта Word
            importFormat: "json",
            typeMap: {
                single: "Один ответ",
                multiple: "Несколько ответов",
                matching: "Сопоставление",
                truefalse: "Да/Нет",
                text: "Короткий ответ",
                essay: "Развернутый ответ",
            },
        };
    },
    mounted() {
        this.getTests();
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
        getTests() {
            this.datasend(`tests/${this.$route.params.id}/get`, "GET").then(
                (response) => {
                    this.tests = response.data;
                    this.syncServerClock(this.tests);
                }
            );
        },
        syncServerClock(tests) {
            const sample = (tests || []).find((test) => test.server_now);
            if (sample?.server_now) {
                this.serverTimeOffsetMs =
                    Date.parse(sample.server_now) - Date.now();
            }
            this.serverNowMs = Date.now() + this.serverTimeOffsetMs;
        },
        getTestAvailability(test) {
            return getTestAvailability(
                test?.settings,
                this.serverNowMs,
                test?.server_timezone || "UTC"
            );
        },
        getTestAvailabilityWindow(test) {
            return getAvailabilityWindowText(test?.settings);
        },
        editTest(testId) {
            this.changeCurrentView("creator", testId);
        },

        async confirmDelete(test) {
            if (
                await confirmAction(
                    `Вы уверены, что хотите удалить тест "${test.title}"? Все результаты этого теста также будут удалены.`
                )
            ) {
                this.error = "";

                this.datasend(`tests/${test.id}`, "DELETE", this.test).then(
                    (response) => {
                        this.getTests();
                        this.showToast(response.message, "success");
                    }
                );
            }
        },

        getTotalPoints(test) {
            return test.questions.reduce(
                (sum, q) => sum + (Number(q.points) || 0),
                0
            );
        },

        formatScore(value) {
            const numericValue = Number(value || 0);
            if (!Number.isFinite(numericValue)) {
                return "0";
            }

            return String(Number(numericValue.toFixed(10)));
        },

        getQuestionTypesCount(test) {
            const types = new Set(test.questions.map((q) => q.type));
            return types.size;
        },

        formatDate(timestamp) {
            if (!timestamp) return "Неизвестно";
            // Если timestamp - это ID (число), преобразуем в дату
            if (typeof timestamp === "number" && timestamp > 1000000) {
                return new Date(timestamp).toLocaleDateString("ru-RU");
            }
            // Если это строка даты
            return new Date(timestamp).toLocaleDateString("ru-RU");
        },

        calculateTestDuration(test) {
            return Math.ceil(test.questions.length * 1 + 2);
        },

        // Показать модальное окно экспорта
        showExportModal(test) {
            this.currentExportTest = test;
            this.showWordOptions = false;
            this.wordExportType = "withAnswers";

            this.$nextTick(() => {
                const modalElement = document.getElementById("exportModal");
                if (modalElement) {
                    const modal = new bootstrap.Modal(modalElement);
                    modal.show();
                }
            });
        },

        // Экспорт в JSON
        async exportJson() {
            if (!this.currentExportTest) return;

            this.error = "";

            try {
                const blob = await this.exportJsonBlob(this.currentExportTest);
                const url = URL.createObjectURL(blob);
                const link = document.createElement("a");
                link.href = url;
                link.download = `test-${
                    this.currentExportTest.title || "export"
                }.json`;
                link.click();
                URL.revokeObjectURL(url);
                this.showToast("Тест успешно экспортирован в JSON!", "success");

                // Закрыть модальное окно
                this.hideExportModal();
            } catch (error) {
                console.error("Ошибка экспорта в JSON:", error);
                this.error = "Ошибка при экспорте в JSON";
                this.showToast("Ошибка при экспорте теста", "danger");
            } finally {
            }
        },

        // Экспорт в Word
        async exportWord() {
            if (!this.currentExportTest) return;

            // Показываем опции Word
            this.showWordOptions = true;

            // Если уже загружается, не показываем опции
        },

        // Подтвержденный экспорт в Word
        async performWordExport() {
            if (!this.currentExportTest) return;

            this.error = "";

            try {
                let blob;

                // Выбираем тип экспорта
                switch (this.wordExportType) {
                    case "withAnswers":
                        blob = await exportTestToWord(this.currentExportTest);
                        break;
                    case "withoutAnswers":
                        blob = await exportTestToWordWithoutAnswers(
                            this.currentExportTest
                        );
                        break;
                    case "separateAnswers":
                        blob = await exportTestToWordWithSeparateAnswers(
                            this.currentExportTest
                        );
                        break;
                    default:
                        blob = await exportTestToWord(this.currentExportTest);
                }

                /*
                const url = URL.createObjectURL( blob ?? new Blob([]) );

                const link = document.createElement("a");
                link.href = url;
                link.download = `test-${
                    this.currentExportTest.title || "export"
                }.docx`;
                link.click();
                URL.revokeObjectURL(url);*/

                let message = "Тест успешно экспортирован в Word!";
                if (this.wordExportType === "withoutAnswers") {
                    message += " (без ответов)";
                } else if (this.wordExportType === "separateAnswers") {
                    message += " (с ответами на отдельной странице)";
                }

                this.showToast(message, "success");
                this.hideExportModal();
            } catch (error) {
                console.error("Ошибка экспорта в Word:", error);
                this.error = "Ошибка при экспорте в Word";
                this.showToast("Ошибка при экспорте теста", "danger");
            } finally {
            }
        },

        // Скрыть модальное окно экспорта
        hideExportModal() {
            const modalElement = document.getElementById("exportModal");
            if (modalElement) {
                const modal = bootstrap.Modal.getInstance(modalElement);
                if (modal) {
                    modal.hide();
                }
            }
        },

        // Метод для получения JSON blob
        async exportJsonBlob(test) {
            return this.datasend(
                `tests/${test.id}/export`,
                "GET",
                null,
                false,
                true
            ).then((response) => {
                return response;
            });
        },

        // Старый метод экспорта (оставляем для обратной совместимости)
        exportTest(test) {
            this.error = "";

            try {
                this.datasend(
                    `tests/${test.id}/export`,
                    "GET",
                    null,
                    false,
                    true
                ).then((response) => {
                    const blob = response;
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement("a");
                    link.href = url;
                    link.download = `test-${test.title || "export"}.json`;
                    link.click();
                    URL.revokeObjectURL(url);
                    this.showToast("Тест успешно экспортирован!", "success");
                });
            } catch (error) {
                this.error = error.message;
                this.$emit("error", error.message);
            } finally {
            }
        },

        // Импорт
        // showImportModal() {
        //     this.importPreview = null;
        //     this.importErrors = [];
        //     this.selectedFile = null;
        //     if (this.$refs.fileInput) {
        //         this.$refs.fileInput.value = "";
        //     }

        //     this.$nextTick(() => {
        //         const modalElement = document.getElementById("importModal");
        //         if (modalElement) {
        //             const modal = new bootstrap.Modal(modalElement);
        //             modal.show();
        //         }
        //     });
        // },

        async handleFileSelect(event) {
            const file = event.target.files[0];
            if (!file) return;

            this.selectedFile = file;
            this.importPreview = null;
            this.importErrors = [];

            const reader = new FileReader();
            reader.onload = async (e) => {
                try {
                    if (this.importFormat === "json") {
                        const testData = JSON.parse(e.target.result);
                        this.validateTestFile(testData);
                        this.importPreview = testData;
                    } else if (this.importFormat === "xml") {
                        // Парсим XML на клиенте
                        const xmlText = e.target.result;
                        const testData = await this.parseMoodleXml(
                            xmlText,
                            file.name
                        );
                        this.importPreview = testData;
                        // Для XML проводим упрощенную валидацию
                        this.validateXmlTestFile(testData);
                    }
                } catch (error) {
                    this.importErrors = [
                        `Ошибка чтения файла: ${error.message}`,
                    ];
                    console.error("Ошибка импорта:", error);
                }
            };

            reader.readAsText(file);
        },

        // Парсер Moodle XML на клиенте
        async parseMoodleXml(xmlText, fileName) {
            return new Promise((resolve, reject) => {
                try {
                    const parser = new DOMParser();
                    const xmlDoc = parser.parseFromString(xmlText, "text/xml");

                    // Проверка на ошибки парсинга
                    const parserError =
                        xmlDoc.getElementsByTagName("parsererror");
                    if (parserError.length > 0) {
                        throw new Error("Некорректный XML формат");
                    }

                    const quizElement = xmlDoc.getElementsByTagName("quiz")[0];
                    if (!quizElement) {
                        throw new Error(
                            "Файл не содержит тестовых данных (отсутствует тег quiz)"
                        );
                    }

                    const questions = [];
                    const questionElements =
                        xmlDoc.getElementsByTagName("question");

                    for (let i = 0; i < questionElements.length; i++) {
                        const qElement = questionElements[i];
                        const type = qElement.getAttribute("type");

                        // Пропускаем категории
                        if (type === "category") continue;

                        try {
                            const question = this.parseQuestion(
                                qElement,
                                type,
                                i
                            );

                            if (Array.isArray(question)) {
                                questions.push(
                                    ...question.filter(Boolean)
                                );
                            } else if (question) {
                                questions.push(question);
                            }
                        } catch (error) {
                            console.warn(
                                `Ошибка парсинга вопроса ${i + 1}:`,
                                error
                            );
                            this.importErrors.push(
                                `Вопрос ${i + 1}: ${error.message}`
                            );
                        }
                    }

                    if (questions.length === 0) {
                        throw new Error(
                            "Не найдено ни одного валидного вопроса"
                        );
                    }

                    // Генерируем название из имени файла
                    const testName = fileName.replace(/\.[^/.]+$/, ""); // Убираем расширение
                    const cleanName = testName.replace(/[^\w\s]/gi, " ").trim();

                    const testData = {
                        title: cleanName || "Импортированный тест",
                        description: fileName,
                        timeLimit: 30, // Значение по умолчанию
                        questions: questions,
                        settings: {
                            shuffleQuestions: false,
                            shuffleAnswers: false,
                        },
                    };
                    this.optimizeImportedImages(testData)
                        .then(() => resolve(testData))
                        .catch(reject);
                } catch (error) {
                    reject(error);
                }
            });
        },
        async optimizeImportedImages(testData) {
            if (!testData || !Array.isArray(testData.questions)) return;

            for (const question of testData.questions) {
                if (question?.image) {
                    question.image = await this.compressDataImageUri(
                        question.image
                    );
                }

                if (question?.type === "single" || question?.type === "multiple") {
                    if (Array.isArray(question.options)) {
                        for (const option of question.options) {
                            if (option?.image) {
                                option.image = await this.compressDataImageUri(
                                    option.image
                                );
                            }
                        }
                    }
                }

                if (question?.type === "matching" && Array.isArray(question.options)) {
                    for (const pair of question.options) {
                        if (pair?.leftImage) {
                            pair.leftImage = await this.compressDataImageUri(
                                pair.leftImage
                            );
                        }
                    }
                }

                if (question?.type === "sorting" && Array.isArray(question.items)) {
                    for (const item of question.items) {
                        if (item?.image) {
                            item.image = await this.compressDataImageUri(
                                item.image
                            );
                        }
                    }
                }
            }
        },
        async compressDataImageUri(src) {
            if (!src || typeof src !== "string" || !src.startsWith("data:image")) {
                return src || "";
            }

            // Не трогаем уже компактные изображения.
            if (src.length <= 45000) {
                return src;
            }

            return new Promise((resolve) => {
                const img = new Image();
                img.onload = () => {
                    const canvas = document.createElement("canvas");
                    let width = img.width;
                    let height = img.height;
                    let quality = 0.82;

                    const maxWidth = 1200;
                    if (width > maxWidth) {
                        const ratio = maxWidth / width;
                        width = Math.round(width * ratio);
                        height = Math.round(height * ratio);
                    }

                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext("2d");
                    if (!ctx) {
                        resolve(src);
                        return;
                    }

                    ctx.drawImage(img, 0, 0, width, height);

                    let result = canvas.toDataURL("image/jpeg", quality);
                    // Пытаемся дополнительно ужать при больших data-uri.
                    while (result.length > 65000 && quality > 0.45) {
                        quality -= 0.1;
                        result = canvas.toDataURL("image/jpeg", quality);
                    }

                    resolve(result || src);
                };
                img.onerror = () => resolve(src);
                img.src = src;
            });
        },

        parseQuestion(qElement, type, index) {
            const nameElement = this.getChildElement(qElement, "name");
            const questionTextElement = this.getChildElement(
                qElement,
                "questiontext"
            );

            if (!questionTextElement) {
                throw new Error("Отсутствует текст вопроса");
            }

            const questionName = nameElement
                ? this.stripTags(
                      this.extractText(
                          this.getChildElement(nameElement, "text")
                      ),
                      ["p", "b"],
                      {
                          keepContent: true,
                      }
                  )
                : `Вопрос ${index + 1}`;

            let questionText = this.extractText(questionTextElement).trim();
            if (!questionText) {
                questionText = (questionName || "").trim() || `Вопрос ${index + 1}`;
            }

            const questionImage = this.extractImage(questionTextElement);

            // Баллы по умолчанию
            const defaultGradeElement = this.getChildElement(
                qElement,
                "defaultgrade"
            );
            const points = defaultGradeElement
                ? parseFloat(this.extractText(defaultGradeElement)) || 1
                : 1;

            // В зависимости от типа вопроса
            switch (type) {
                case "multichoice":
                    return this.parseMultichoiceQuestion(
                        qElement,
                        questionName,
                        questionText,
                        points,
                        questionImage
                    );
                case "matching":
                    return this.parseMatchingQuestion(
                        qElement,
                        questionName,
                        questionText,
                        points,
                        questionImage
                    );
                case "gapselect":
                    return this.parseGapselectQuestion(
                        qElement,
                        questionName,
                        questionText,
                        points,
                        questionImage
                    );
                case "shortanswer":
                    return this.parseShortanswerQuestion(
                        qElement,
                        questionName,
                        questionText,
                        points,
                        questionImage
                    );
                case "numerical":
                    return this.parseNumericalQuestion(
                        qElement,
                        questionName,
                        questionText,
                        points,
                        questionImage
                    );
                case "essay":
                    return this.parseEssayQuestion(
                        qElement,
                        questionName,
                        questionText,
                        points,
                        questionImage
                    );
                case "sorting":
                    return this.parseSortingQuestion(
                        qElement,
                        questionName,
                        questionText,
                        points,
                        questionImage
                    );
                case "truefalse":
                    return this.parseTruefalseQuestion(
                        qElement,
                        questionName,
                        questionText,
                        points,
                        questionImage
                    );
                default:
                    throw new Error(
                        `Неподдерживаемый тип вопроса Moodle: ${type}. Вопрос пропущен.`
                    );
            }
        },
        parseSortingQuestion(qElement, name, text, points, image) {
            const itemElements =
                qElement.getElementsByTagName("dragitem") ||
                qElement.getElementsByTagName("item");
            const items = [];

            for (let i = 0; i < itemElements.length; i++) {
                const itemElement = itemElements[i];
                const itemText = this.extractText(itemElement);
                const itemImage = this.extractImage(itemElement);

                items.push({
                    id: i,
                    text: this.stripTags(itemText, ["p", "b"], {
                        keepContent: true,
                    }),
                    image: itemImage,
                    correctPosition: i,
                });
            }

            // Если нет элементов, создаем два по умолчанию
            if (items.length === 0) {
                items.push(
                    {
                        id: 0,
                        text: "Первый элемент",
                        image: null,
                        correctPosition: 0,
                    },
                    {
                        id: 1,
                        text: "Второй элемент",
                        image: null,
                        correctPosition: 1,
                    }
                );
            }

            return {
                id: this.generateId(),
                type: "sorting",
                text: this.stripTags(text, ["p", "b"], {
                    keepContent: true,
                }),
                image: image,
                points: points,
                items: items,
                correctOrder: items.map((_, index) => index),
                explanation: "",
            };
        },
        parseMultichoiceQuestion(qElement, name, text, points, image) {
            let answerElements = this.getMoodleDirectChildElements(
                qElement,
                "answer"
            );
            if (answerElements.length === 0) {
                answerElements = Array.from(
                    qElement.getElementsByTagName("answer")
                );
            }
            const answers = [];
            let correctAnswersCount = 0;
            for (let i = 0; i < answerElements.length; i++) {
                const answerElement = answerElements[i];
                const answerText = this.extractText(answerElement);
                const answerImage = this.extractImage(answerElement);
                //!!!
                const fraction = parseFloat(
                    answerElement.getAttribute("fraction") || "0"
                );
                const isCorrect = fraction > 0;

                if (isCorrect) correctAnswersCount++;

                let optionText = this.stripTags(answerText, ["p", "b"], {
                    keepContent: true,
                });
                const optionImage = answerImage || "";
                if (
                    String(optionText).trim() === "" &&
                    String(optionImage).trim() === ""
                ) {
                    optionText = `Вариант ${i + 1}`;
                } else if (String(optionText).trim() === "") {
                    optionText = `Изображение ${i + 1}`;
                }

                answers.push({
                    id: i + 1,
                    text: optionText,
                    correct: isCorrect,
                    image: optionImage,
                    points: isCorrect ? points : 0,
                });
            }

            // Moodle иногда экспортирует пустой первый/промежуточный вариант.
            // Убираем полностью пустые (без текста и без картинки), если остаётся ≥2 вариантов.
            const nonempty = answers.filter(
                (a) =>
                    String(a.text ?? "").trim() !== "" ||
                    !!(a.image && String(a.image).trim() !== "")
            );
            if (nonempty.length >= 2 && nonempty.length < answers.length) {
                nonempty.forEach((a, idx) => {
                    a.id = idx + 1;
                });
                answers.splice(0, answers.length, ...nonempty);
                correctAnswersCount = answers.filter((a) => a.correct).length;
            }

            if (answers.length < 2) {
                throw new Error(
                    "В вопросе с выбором ответа меньше двух вариантов"
                );
            }
            if (correctAnswersCount === 0) {
                throw new Error(
                    "В вопросе с выбором ответа не отмечен правильный вариант"
                );
            }

            // Moodle хранит режим выбора в дочернем <single>, а не в атрибуте.
            const singleElement = this.getChildElement(qElement, "single");
            const singleValue = (singleElement?.textContent || "")
                .trim()
                .toLowerCase();
            const isSingleChoice =
                singleValue !== "false" && correctAnswersCount <= 1;

            // Проверяем shuffleanswers по значению, а не по факту наличия тега.
            const shuffleElement = this.getChildElement(
                qElement,
                "shuffleanswers"
            );
            const shuffleValue = (shuffleElement?.textContent || "")
                .trim()
                .toLowerCase();
            const shuffleAnswers =
                shuffleValue === "1" || shuffleValue === "true";

            return {
                id: this.generateId(),
                type: isSingleChoice ? "single" : "multiple",
                text: this.stripTags(text, ["p", "b"], {
                    keepContent: true,
                }),
                image: image,
                points: points,
                options: answers,
                explanation: "",
                settings: {
                    shuffleAnswers: shuffleAnswers,
                },
            };
        },

        stripTags(str, tags, options = {}) {
            const {
                keepContent = false,
                selfClosing = true,
                removeCData = true,
                keepCDataContent = true,
            } = options;

            const tagList = Array.isArray(tags) ? tags : [tags];
            let result = str;

            // Обработка CDATA (если включена опция)
            if (removeCData) {
                if (keepCDataContent) {
                    // Удаляем только теги CDATA, оставляя содержимое
                    result = result.replace(/<!\[CDATA\[(.*?)\]\]>/gis, "$1");
                } else {
                    // Удаляем CDATA полностью с содержимым
                    result = result.replace(/<!\[CDATA\[.*?\]\]>/gis, "");
                }
            }

            // Обработка тегов
            tagList.forEach((tag) => {
                // Регулярное выражение для парных тегов
                let regex;

                if (keepContent) {
                    // Удаляем только теги, оставляя содержимое
                    regex = new RegExp(`</?${tag}[^>]*>`, "gsi");
                } else {
                    // Удаляем теги вместе с содержимым
                    if (selfClosing) {
                        regex = new RegExp(
                            `<${tag}[^>]*?(?:>.*?</${tag}>|/?>)`,
                            "gsi"
                        );
                    } else {
                        regex = new RegExp(`<${tag}[^>]*>.*?</${tag}>`, "gsi");
                    }
                }

                result = result.replace(regex, keepContent ? "" : "");
            });

            return result;
        },

        parseMatchingQuestion(qElement, name, text, points, image) {
            const subQuestions = qElement.getElementsByTagName("subquestion");
            const options = [];

            for (let i = 0; i < subQuestions.length; i++) {
                const subQ = subQuestions[i];
                const questionText = this.extractText(subQ);
                const leftImage = this.extractImage(subQ);
                const answerElement = subQ.getElementsByTagName("answer")[0];

                if (answerElement) {
                    const answerText = this.extractText(answerElement);
                    const left = this.stripTags(questionText, ["p", "b"], {
                        keepContent: true,
                    }).trim();
                    const right = this.stripTags(answerText, ["p", "b"], {
                        keepContent: true,
                    }).trim();

                    // В Moodle matching могут встречаться служебные элементы
                    // с пустой левой частью. Не включаем их, иначе бэкенд
                    // валидатор отклонит вопрос.
                    if ((left === "" && !leftImage) || right === "") {
                        continue;
                    }

                    options.push({
                        left,
                        right,
                        leftImage: leftImage,
                    });
                }
            }

            if (options.length < 2) {
                throw new Error(
                    "В вопросе на сопоставление меньше двух корректных пар"
                );
            }

            return {
                id: this.generateId(),
                type: "matching",
                text: text,
                points: points,
                image: image,
                options: options,
                explanation: "",
            };
        },

        parseGapselectQuestion(qElement, name, text, points, image) {
            const selectOptions = Array.from(
                this.getMoodleDirectChildElements(qElement, "selectoption")
            )
                .map((optionElement, index) => {
                    const groupElement = this.getChildElement(
                        optionElement,
                        "group"
                    );
                    const optionText = this.stripTags(
                        this.extractText(optionElement),
                        ["p", "b"],
                        { keepContent: true }
                    ).trim();
                    const optionImage = this.extractImage(optionElement);

                    return {
                        index,
                        group: (groupElement?.textContent || "1").trim(),
                        text: optionText,
                        image: optionImage,
                    };
                });

            if (selectOptions.length === 0) {
                throw new Error("Вопрос gapselect не содержит вариантов выбора");
            }

            const placeholderNumbers = Array.from(
                new Set(
                    Array.from(text.matchAll(/\[\[(\d+)]]/g)).map((match) =>
                        parseInt(match[1], 10)
                    )
                )
            ).filter((number) => Number.isInteger(number) && number > 0);

            if (placeholderNumbers.length === 0) {
                throw new Error(
                    "В вопросе gapselect не найдены пропуски [[n]]"
                );
            }

            const shuffleElement = this.getChildElement(
                qElement,
                "shuffleanswers"
            );
            const shuffleValue = (shuffleElement?.textContent || "")
                .trim()
                .toLowerCase();
            const shuffleAnswers =
                shuffleValue === "1" || shuffleValue === "true";

            const totalPoints = Number(points) > 0 ? Number(points) : 1;
            const basePoints = Math.max(
                1,
                Math.floor(totalPoints / placeholderNumbers.length)
            );
            const extraPoints = Math.max(
                0,
                totalPoints - basePoints * placeholderNumbers.length
            );

            const generatedQuestions = placeholderNumbers
                .map((placeholderNumber, gapIndex) => {
                    // Номер [[n]] в Moodle указывает на n-й selectoption
                    // (нумерация сквозная по всем группам).
                    const correctOption =
                        selectOptions[placeholderNumber - 1];
                    if (!correctOption) {
                        return null;
                    }

                    const groupOptions = selectOptions.filter(
                        (option) =>
                            option.group === correctOption.group &&
                            (option.text !== "" || option.image !== "")
                    );
                    const correctIndex = groupOptions.findIndex(
                        (option) => option.index === correctOption.index
                    );
                    if (correctIndex === -1) {
                        return null;
                    }
                    if (groupOptions.length < 2) {
                        throw new Error(
                            "В вопросе gapselect меньше двух вариантов выбора"
                        );
                    }

                    let questionText = text;
                    placeholderNumbers.forEach((number) => {
                        let replacement = "______";
                        if (number !== placeholderNumber) {
                            replacement =
                                selectOptions[number - 1]?.text || "______";
                        }
                        questionText = questionText.replace(
                            new RegExp(`\\[\\[${number}]]`, "g"),
                            replacement
                        );
                    });

                    const options = groupOptions.map(
                        (option, optionIndex) => {
                            const isCorrect = optionIndex === correctIndex;
                            return {
                                id: optionIndex + 1,
                                text:
                                    option.text ||
                                    `Изображение ${optionIndex + 1}`,
                                correct: isCorrect,
                                image: option.image || "",
                                points: isCorrect
                                    ? basePoints +
                                      (gapIndex === 0 ? extraPoints : 0)
                                    : 0,
                            };
                        }
                    );

                    return {
                        id: this.generateId(),
                        type: "single",
                        text: questionText,
                        image: image,
                        points:
                            basePoints + (gapIndex === 0 ? extraPoints : 0),
                        options: options,
                        explanation: "",
                        settings: {
                            shuffleAnswers: shuffleAnswers,
                        },
                    };
                })
                .filter(Boolean);

            if (generatedQuestions.length === 0) {
                throw new Error(
                    "Не удалось преобразовать вопрос gapselect: пропуски не соответствуют вариантам"
                );
            }

            return generatedQuestions;
        },

        parseShortanswerQuestion(qElement, name, text, points, image) {
            const answerElements = qElement.getElementsByTagName("answer");
            const correctAnswers = [];

            for (let i = 0; i < answerElements.length; i++) {
                const answerText = this.extractText(answerElements[i]);

                if (answerText && answerText.trim()) {
                    correctAnswers.push(answerText.trim());
                }
            }

            if (correctAnswers.length === 0) {
                throw new Error(
                    "В вопросе с коротким ответом не указан правильный ответ"
                );
            }

            return {
                id: this.generateId(),
                type: "text",
                text: text,
                image: image,
                points: points,
                correctAnswer: JSON.stringify(correctAnswers),
                options: correctAnswers,
                explanation: "",
            };
        },

        parseNumericalQuestion(qElement, name, text, points, image) {
            const answerElements = qElement.getElementsByTagName("answer");
            const correctAnswers = [];

            for (let i = 0; i < answerElements.length; i++) {
                const answerElement = answerElements[i];
                const fraction = parseFloat(
                    answerElement.getAttribute("fraction") || "0"
                );
                const answerText = this.extractText(answerElement);

                if (
                    fraction > 0 &&
                    answerText &&
                    answerText.toString().trim() !== ""
                ) {
                    correctAnswers.push(answerText.toString().trim());
                }
            }

            // Для совместимости: если корректный ответ не отмечен fraction,
            // используем первый непустой ответ как fallback.
            if (correctAnswers.length === 0) {
                for (let i = 0; i < answerElements.length; i++) {
                    const answerText = this.extractText(answerElements[i]);
                    if (answerText && answerText.toString().trim() !== "") {
                        correctAnswers.push(answerText.toString().trim());
                        break;
                    }
                }
            }

            if (correctAnswers.length === 0) {
                throw new Error(
                    "В числовом вопросе не указан правильный ответ"
                );
            }

            return {
                id: this.generateId(),
                type: "text",
                text: text,
                image: image,
                points: points,
                correctAnswer: JSON.stringify(correctAnswers),
                options: correctAnswers,
                explanation: "",
            };
        },

        parseEssayQuestion(qElement, name, text, points, image) {
            throw new Error(
                "Тип вопроса essay не поддерживается. Вопрос пропущен."
            );
        },

        parseTruefalseQuestion(qElement, name, text, points, image) {
            const answerElements = qElement.getElementsByTagName("answer");
            let correctAnswer = null;

            for (let i = 0; i < answerElements.length; i++) {
                const answerElement = answerElements[i];
                const fraction = parseFloat(
                    answerElement.getAttribute("fraction") || "0"
                );
                if (fraction > 0) {
                    const answerText = this.extractText(answerElement);
                    correctAnswer =
                        answerText.toLowerCase() === "true" ||
                        answerText === "1";
                    break;
                }
            }

            if (correctAnswer === null) {
                throw new Error("В вопросе Да/Нет не выбран правильный ответ");
            }

            return {
                id: this.generateId(),
                type: "truefalse",
                text: text,
                image: image,
                points: points,
                options: correctAnswer ? "true" : "false",
                explanation: "",
            };
        },

        // Вспомогательные методы для работы с DOM
        getChildElement(parent, tagName) {
            const elements = parent.getElementsByTagName(tagName);
            return elements.length > 0 ? elements[0] : null;
        },

        extractTextFromHTML(html) {
            if (!html) {
                return "";
            }
            return html
                .replace(/&nbsp;|&#160;|&#x0*A0;/gi, " ")
                .replace(/<[^>]*>/g, "") // Удалить все теги
                .replace(/<!\[CDATA\[[\s\S]*?]]>/g, "") // Удалить CDATA
                .replace(/&[a-z]+;/gi, "") // Прочие HTML-сущности
                .replace(/]]>/g, "") // Удалить оставшиеся ]]>
                .replace(/\[CDATA\[/g, "") // Удалить оставшиеся [CDATA[
                .replace(/[\u200B-\u200D\uFEFF]/g, "") // zero-width / BOM
                .replace(/\s+/g, " ") // Убрать лишние пробелы
                .trim();
        },

        /**
         * Прямые дочерние элементы с заданным localName (без вложенных одноимённых тегов).
         */
        getMoodleDirectChildElements(parent, localName) {
            const out = [];
            if (!parent || !localName) {
                return out;
            }
            const nodes = parent.children || parent.childNodes || [];
            for (let i = 0; i < nodes.length; i++) {
                const el = nodes[i];
                if (!el || el.nodeType !== 1) {
                    continue;
                }
                const nodeName = el.localName || el.nodeName;
                if (nodeName === localName) {
                    out.push(el);
                }
            }
            return out;
        },

        /**
         * Прямой дочерний <text> у Moodle-узла.
         * У <answer> иногда несколько соседних <text> (пустой + с вариантом) —
         * берём первый с непустым сырым содержимым.
         */
        getMoodleTextNode(parent) {
            if (!parent) {
                return null;
            }
            const directTexts = this.getMoodleDirectChildElements(
                parent,
                "text"
            );
            if (directTexts.length > 1) {
                for (let i = 0; i < directTexts.length; i++) {
                    const raw = this.getMoodleTextElementRawContent(
                        directTexts[i]
                    ).trim();
                    if (raw) {
                        return directTexts[i];
                    }
                }
                return directTexts[0];
            }
            if (directTexts.length === 1) {
                return directTexts[0];
            }
            const list = parent.getElementsByTagName("text");
            return list.length > 0 ? list[0] : null;
        },

        /**
         * Moodle XML: содержимое вопроса часто лежит в CDATA внутри <text>.
         * В режиме text/xml у DOMParser у <text> часто пустой innerHTML,
         * при этом textContent / дочерние CDATA-секции содержат разметку.
         */
        getMoodleTextElementRawContent(textElement) {
            if (!textElement) return "";

            let html = textElement.innerHTML || "";
            if (html.trim()) {
                return html;
            }

            html = textElement.textContent || "";
            if (html.trim()) {
                return html;
            }

            const parts = [];
            const childNodes = textElement.childNodes || [];
            for (let i = 0; i < childNodes.length; i++) {
                const node = childNodes[i];
                if (node.nodeType === 4) {
                    parts.push(node.data || "");
                } else if (node.nodeType === 3) {
                    parts.push(node.nodeValue || "");
                } else if (
                    node.nodeType === 1 &&
                    typeof XMLSerializer !== "undefined"
                ) {
                    parts.push(new XMLSerializer().serializeToString(node));
                }
            }

            return parts.join("");
        },

        extractText(element) {
            if (!element) return "";
            const textElement = this.getMoodleTextNode(element);
            if (!textElement) return "";

            const html = this.getMoodleTextElementRawContent(textElement);

            return this.stripTags(
                this.extractTextFromHTML(html.replace(/\n/g, " ")),
                ["p", "b", "img"],
                {
                    keepContent: true,
                }
            );
        },

        extractImage(element) {
            if (!element) return "";
            const textElement = this.getMoodleTextNode(element);
            if (!textElement) return "";

            const raw = this.getMoodleTextElementRawContent(textElement);
            let match = raw.match(/src\s*=\s*"([^"]*)"/i);
            if (!match) {
                match = raw.match(/src\s*=\s*'([^']*)'/i);
            }

            const src = match ? match[1] : null;
            return this.resolveMoodleImageSrc(src, element);
        },

        /**
         * Moodle хранит вложенные файлы отдельными узлами <file> рядом с <text>,
         * а в HTML оставляет ссылки вида @@PLUGINFILE@@/имя.jpg. Собираем карту
         * имя файла -> data URI, чтобы картинки не терялись при импорте.
         */
        buildMoodleFileMap(container) {
            const fileMap = new Map();
            if (!container || !container.getElementsByTagName) {
                return fileMap;
            }

            const fileElements = container.getElementsByTagName("file");
            for (let i = 0; i < fileElements.length; i++) {
                const fileElement = fileElements[i];
                const name = fileElement.getAttribute("name") || "";
                const encoding = (
                    fileElement.getAttribute("encoding") || ""
                ).toLowerCase();
                if (encoding !== "base64") {
                    continue;
                }

                const base64 = (fileElement.textContent || "").replace(
                    /\s+/g,
                    ""
                );
                if (!name || !base64) {
                    continue;
                }

                const mimeType = this.getMoodleFileMimeType(name);
                fileMap.set(
                    this.normalizeMoodleFileName(name),
                    `data:${mimeType};base64,${base64}`
                );
            }

            return fileMap;
        },

        normalizeMoodleFileName(name) {
            let value = String(name || "").trim();
            try {
                value = decodeURIComponent(value);
            } catch (error) {
                // Оставляем исходное имя, если оно содержит некорректный escape.
            }
            value = value.replace(/\\/g, "/");
            const parts = value.split("/");
            return (parts[parts.length - 1] || value).toLowerCase();
        },

        getMoodleFileMimeType(name) {
            const extension = String(name || "")
                .split(".")
                .pop()
                .toLowerCase();

            switch (extension) {
                case "png":
                    return "image/png";
                case "gif":
                    return "image/gif";
                case "webp":
                    return "image/webp";
                case "svg":
                    return "image/svg+xml";
                case "bmp":
                    return "image/bmp";
                case "jpeg":
                case "jpg":
                default:
                    return "image/jpeg";
            }
        },

        resolveMoodleImageSrc(src, container) {
            if (!src || !src.startsWith("@@PLUGINFILE@@")) {
                return src || "";
            }

            const fileMap = this.buildMoodleFileMap(container);
            const path = src
                .slice("@@PLUGINFILE@@".length)
                .replace(/^\/+/, "")
                .split(/[?#]/)[0];
            const key = this.normalizeMoodleFileName(path);

            return fileMap.get(key) || src;
        },

        generateId() {
            return Date.now() + Math.floor(Math.random() * 1000);
        },

        getUniqueQuestionTypes(test) {
            if (!test || !test.questions) return [];
            const typeMap = {
                single: "Один ответ",
                multiple: "Несколько ответов",
                matching: "Сопоставление",
                text: "Короткий ответ",
                essay: "Развернутый ответ",
                sorting: "Упорядочивание",
            };

            const types = new Set(
                test.questions.map((q) => typeMap[q.type] || q.type)
            );
            return Array.from(types);
        },

        // Упрощенная валидация для XML
        validateXmlTestFile(testData) {
            this.importErrors = [];

            if (!testData.title) {
                this.importErrors.push("Отсутствует название теста");
            }

            if (!testData.questions || !Array.isArray(testData.questions)) {
                this.importErrors.push("Отсутствуют вопросы");
            } else if (testData.questions.length === 0) {
                this.importErrors.push(
                    "Не найдено ни одного валидного вопроса"
                );
            }

            // Проверяем каждый вопрос
            testData.questions.forEach((question, index) => {
                if (!question.text || question.text.trim() === "") {
                    this.importErrors.push(
                        `Вопрос ${index + 1}: отсутствует текст вопроса`
                    );
                }

                if (!question.type) {
                    this.importErrors.push(
                        `Вопрос ${index + 1}: отсутствует тип вопроса`
                    );
                }

                if (!question.points || question.points <= 0) {
                    this.importErrors.push(
                        `Вопрос ${index + 1}: неверные баллы (${
                            question.points
                        })`
                    );
                }

                // Проверка в зависимости от типа вопроса
                switch (question.type) {
                    case "single":
                    case "multiple":
                        break;

                    case "matching":
                        if (
                            !question.options ||
                            !Array.isArray(question.options) ||
                            question.options.length === 0
                        ) {
                            this.importErrors.push(
                                `Вопрос ${
                                    index + 1
                                }: отсутствуют пары для сопоставления`
                            );
                        }
                        break;

                    case "text":
                        if (
                            !question.correctAnswer ||
                            question.correctAnswer.trim() === ""
                        ) {
                            this.importErrors.push(
                                `Вопрос ${
                                    index + 1
                                }: отсутствует правильный ответ`
                            );
                        }
                        break;
                }
            });

            // Информационное сообщение для XML
            // if (this.importErrors.length === 0) {
            //     this.importErrors.push(
            //         "Файл прошел базовую проверку. Для точной проверки импортируйте тест."
            //     );
            // }
        },

        validateTestFile(testData) {
            this.importErrors = [];

            const requiredFields = ["title", "questions"];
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

        async importTest() {
            if (!this.importPreview || this.importErrors.length > 0) return;

            this.error = "";

            try {
                let formData = new FormData();
                formData.append("tree_id", this.$route.params.id);
                formData.append("format", this.importFormat);

                if (this.importFormat === "json") {
                    formData.append("file", this.selectedFile);
                }

                // Для XML добавляем распарсенные данные
                if (this.importFormat === "xml") {
                    formData.append(
                        "xml_data",
                        JSON.stringify(this.importPreview)
                    );
                    formData.append(
                        "grading",
                        JSON.stringify([
                            {
                                minScore: 0,
                                max_score: 59,
                                grade: "Неудовлетворительно",
                            },
                            {
                                minScore: 60,
                                max_score: 74,
                                grade: "Удовлетворительно",
                            },
                            { minScore: 75, max_score: 89, grade: "Хорошо" },
                            { minScore: 90, max_score: 100, grade: "Отлично" },
                        ])
                    );
                }

                // Используем существующий метод datasend для отправки
                this.datasend("tests/import", "POST", formData, true)
                    .then((response) => {
                        this.showToast(response.message, "success");
                        this.getTests();
                        const modalElement =
                            document.getElementById("importModal");
                        if (modalElement) {
                            const modal =
                                bootstrap.Modal.getInstance(modalElement);
                            if (modal) {
                                modal.hide();
                            }
                        }
                    })
                    .catch((error) => {
                        this.error = error.message;
                        this.showToast(
                            `Ошибка импорта: ${error.message}`,
                            "danger"
                        );
                    });
            } catch (error) {
                this.error = error.message;
                this.$emit("error", error.message);
            } finally {
            }
        },

        showImportModal() {
            this.importPreview = null;
            this.importErrors = [];
            this.selectedFile = null;
            this.importFormat = "json";
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = "";
            }

            this.$nextTick(() => {
                const modalElement = document.getElementById("importModal");
                if (modalElement) {
                    const modal = new bootstrap.Modal(modalElement);
                    modal.show();
                }
            });
        },
    },
};
</script>

<style scoped>
.test-management-card {
    transition: all 0.3s ease;
}

.test-management-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    border-color: #0d6efd;
}

.test-meta {
    border-top: 1px solid #e9ecef;
    border-bottom: 1px solid #e9ecef;
    padding: 10px 0;
}

.test-settings {
    min-height: 40px;
}

.test-stats {
    font-size: 0.8rem;
}

.btn-group .btn {
    flex: 1;
}

import-preview {
    max-height: 500px;
    overflow-y: auto;
}

.accordion-button {
    font-size: 0.9rem;
    padding: 0.5rem 1rem;
}

.accordion-body {
    font-size: 0.85rem;
    padding: 0.75rem;
}

/* Стили для изображений в предпросмотре */
.import-preview img {
    max-width: 100px;
    max-height: 100px;
    margin: 5px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

/* Стили для модального окна экспорта */
.list-group-item:hover {
    background-color: #f8f9fa;
    cursor: pointer;
}

.list-group-item:active {
    background-color: #e9ecef;
}

.form-check {
    padding-left: 2rem;
}

.form-check-input {
    margin-left: -2rem;
}
</style>
