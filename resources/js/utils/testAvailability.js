export function normalizeAvailabilityDateTime(value) {
    if (!value) {
        return "";
    }

    const normalized = String(value).trim().replace(" ", "T");
    const match = normalized.match(/^(\d{4}-\d{2}-\d{2}T\d{2}:\d{2})/);
    return match ? match[1] : "";
}

export function formatAvailabilityDateTime(value) {
    const normalized = normalizeAvailabilityDateTime(value);
    if (!normalized) {
        return "";
    }

    const [date, time] = normalized.split("T");
    const [year, month, day] = date.split("-");
    return `${day}.${month}.${year} ${time}`;
}

const serverDateTimeFormatters = new Map();

function getServerDateTimeFormatter(timezone) {
    const key = timezone || "UTC";
    if (!serverDateTimeFormatters.has(key)) {
        serverDateTimeFormatters.set(
            key,
            new Intl.DateTimeFormat("sv-SE", {
                timeZone: key,
                year: "numeric",
                month: "2-digit",
                day: "2-digit",
                hour: "2-digit",
                minute: "2-digit",
                second: "2-digit",
                hourCycle: "h23",
            })
        );
    }

    return serverDateTimeFormatters.get(key);
}

export function getServerLocalDateTime(nowMs = Date.now(), timezone = "UTC") {
    try {
        const formatter = getServerDateTimeFormatter(timezone);
        const parts = formatter.formatToParts(new Date(nowMs));
        const values = {};
        parts.forEach((part) => {
            values[part.type] = part.value;
        });

        if (
            values.year &&
            values.month &&
            values.day &&
            values.hour &&
            values.minute &&
            values.second
        ) {
            return `${values.year}-${values.month}-${values.day}T${values.hour}:${values.minute}:${values.second}`;
        }
    } catch (error) {
        // Ниже используется запасной вариант в UTC.
    }

    return new Date(nowMs).toISOString().slice(0, 19);
}

export function getTestAvailability(
    settings,
    nowMs = Date.now(),
    timezone = "UTC"
) {
    const safeSettings = settings || {};
    const enabled = safeSettings.isAvailable !== false;
    const availableFrom = normalizeAvailabilityDateTime(
        safeSettings.availableFrom
    );
    const availableTo = normalizeAvailabilityDateTime(safeSettings.availableTo);
    const serverNow = getServerLocalDateTime(nowMs, timezone);

    let available = true;
    let status = "available";
    let message = "";

    if (!enabled) {
        available = false;
        status = "disabled";
        message = "Прохождение теста отключено.";
    } else if (availableFrom && serverNow < `${availableFrom}:00`) {
        available = false;
        status = "not_started";
        message = `Тест будет доступен с ${formatAvailabilityDateTime(
            availableFrom
        )}.`;
    } else if (availableTo && serverNow > `${availableTo}:00`) {
        available = false;
        status = "ended";
        message = `Срок прохождения теста истёк ${formatAvailabilityDateTime(
            availableTo
        )}.`;
    }

    return {
        available,
        status,
        message,
        availableFrom,
        availableTo,
        timezone,
    };
}

export function getAvailabilityWindowText(settings) {
    const safeSettings = settings || {};
    const from = formatAvailabilityDateTime(safeSettings.availableFrom);
    const to = formatAvailabilityDateTime(safeSettings.availableTo);

    if (from && to) {
        return `с ${from} по ${to}`;
    }
    if (from) {
        return `с ${from}`;
    }
    if (to) {
        return `до ${to}`;
    }

    return "без ограничения по времени";
}
