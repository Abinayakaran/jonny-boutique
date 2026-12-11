/**
 * Smart Fit engine — runs entirely in the shopper's browser.
 *
 * Body measurements never leave the device: they are not sent to the server, placed in URLs
 * or recorded in analytics. The engine is pure (no DOM, no network) so it is unit-tested with
 * `node --test resources/js/smart-fit`.
 *
 * Chart payload (from SizeChart::toEnginePayload, all values in inches):
 *   { type: 'garment'|'body', category, cut, stretch, tolerance, required: [...], measures: [...],
 *     rows: [{ size, available, m: { bust: 40 | [34, 36], ... } }] }
 *
 * Input:
 *   { mode: 'body'|'garment', unit: 'in'|'cm', values: { bust: '36', ... },
 *     fit: 'fitted'|'regular'|'relaxed', length: 'any'|'short'|'medium'|'long' }
 *
 * In 'garment' mode the shopper measures a garment they own that fits well, laid flat:
 * bust/waist/hip are flat widths (doubled here); shoulder and length are linear.
 */

export const CM_PER_INCH = 2.54;

export const LABELS = { bust: 'Bust / chest', waist: 'Waist', hip: 'Hip', shoulder: 'Shoulder', length: 'Length' };

const CIRCUMFERENCES = ['bust', 'waist', 'hip'];

/** Plausible adult ranges in inches (after doubling flat widths). */
export const LIMITS = { bust: [24, 70], waist: [18, 66], hip: [26, 76], shoulder: [10, 24], length: [12, 65] };

/** Minimum wearing ease (garment − body, inches) below which a garment will not fit, by fabric stretch. */
const MIN_EASE = {
    none: { bust: 1, waist: 0.5, hip: 1 },
    low: { bust: 0.5, waist: 0, hip: 0.5 },
    medium: { bust: -0.5, waist: -1, hip: -0.5 },
    high: { bust: -1.5, waist: -2, hip: -1.5 },
};

/** Ideal ease for each fit preference (woven fabric). Stretch fabrics need less. */
const IDEAL_EASE = {
    fitted: { bust: 2, waist: 2, hip: 2.5 },
    regular: { bust: 4, waist: 4, hip: 4.5 },
    relaxed: { bust: 6, waist: 6, hip: 6.5 },
};
const STRETCH_ADJUST = { none: 0, low: -0.5, medium: -1, high: -2 };

/** Beyond this much ease the garment is too big to recommend (kurtas/dresses flare at waist and hip). */
const MAX_EASE = { bust: 8, waist: 10, hip: 10 };
const MAX_EASE_FLARED = { bust: 8, waist: 14, hip: 14 };

const WEIGHT = { bust: 1, hip: 0.9, waist: 0.7 };

/** Garment comparison: acceptable difference (chart − your garment) before it no longer matches. */
const COMPARE_LIMITS = { bust: [-1.5, 4], waist: [-1.5, 5], hip: [-1.5, 4], shoulder: [-1, 1.5] };
const PREF_SHIFT = { fitted: -1, regular: 0, relaxed: 1 };

export function toInches(value, unit) {
    return unit === 'cm' ? value / CM_PER_INCH : value;
}

export function fromInches(value, unit) {
    return unit === 'cm' ? value * CM_PER_INCH : value;
}

/** Rounded display value in the shopper's unit (0.5 in / 1 cm steps). */
export function display(inches, unit) {
    const v = fromInches(inches, unit);
    return unit === 'cm' ? Math.round(v) : Math.round(v * 2) / 2;
}

const round1 = (v) => Math.round(v * 10) / 10;
const isRange = (v) => Array.isArray(v) && v.length === 2;

/**
 * Validates and normalises shopper input.
 * @returns {{ values: Record<string, number>, errors: Record<string, string> }}
 */
export function validate(chart, input) {
    const errors = {};
    const values = {};
    const unit = input.unit === 'cm' ? 'cm' : 'in';
    const wanted = chart.measures || Object.keys(LABELS);

    for (const key of wanted) {
        const raw = input.values?.[key];
        const text = raw === undefined || raw === null ? '' : String(raw).trim().replace(',', '.');
        const required = chart.required.includes(key);

        if (text === '') {
            if (required) errors[key] = `${LABELS[key]} is needed for this style.`;
            continue;
        }

        const num = Number(text);
        if (!Number.isFinite(num) || num <= 0) {
            errors[key] = `Enter ${LABELS[key].toLowerCase()} as a number.`;
            continue;
        }

        const doubled = input.mode === 'garment' && CIRCUMFERENCES.includes(key) ? num * 2 : num;
        const inches = toInches(doubled, unit);
        const [lo, hi] = LIMITS[key];
        if (inches < lo || inches > hi) {
            const shownLo = display(input.mode === 'garment' && CIRCUMFERENCES.includes(key) ? lo / 2 : lo, unit);
            const shownHi = display(input.mode === 'garment' && CIRCUMFERENCES.includes(key) ? hi / 2 : hi, unit);
            errors[key] = `${LABELS[key]} should be between ${shownLo} and ${shownHi} ${unit}. Please check the unit and measurement.`;
            continue;
        }
        values[key] = inches;
    }

    return { values, errors };
}

/**
 * Recommends a size.
 * @returns {{
 *   status: 'ok'|'no_match'|'invalid'|'unavailable',
 *   errors?: Record<string,string>, message?: string,
 *   recommended?: object, alternative?: object|null, rejected: Array<{size:string, reasons:string[]}>,
 *   notes: string[]
 * }}
 */
export function recommend(chart, input) {
    const notes = [];
    const fit = IDEAL_EASE[input.fit] ? input.fit : 'regular';
    const lengthPref = ['short', 'medium', 'long'].includes(input.length) ? input.length : 'any';

    if (!chart || !Array.isArray(chart.rows) || chart.rows.length === 0) {
        return { status: 'unavailable', message: 'Fit check is unavailable for this product.', rejected: [], notes };
    }
    if (input.mode === 'garment' && chart.type !== 'garment') {
        return {
            status: 'unavailable',
            message: 'This product’s size chart lists body measurements, so comparing with a garment you own isn’t reliable. Please use “My body measurements”.',
            rejected: [],
            notes,
        };
    }

    const { values, errors } = validate(chart, input);
    if (Object.keys(errors).length) {
        return { status: 'invalid', errors, rejected: [], notes };
    }

    const lengths = chart.rows.map((r) => r.m.length).filter((v) => typeof v === 'number');
    const evaluated = chart.rows.map((row) => {
        if (input.mode === 'garment') return evaluateCompare(chart, row, values, fit);
        return chart.type === 'body' ? evaluateBodyRange(chart, row, values, fit) : evaluateGarment(chart, row, values, fit);
    });

    // Length preference nudges the ranking only; it never overrides a hard fit failure.
    if (lengthPref !== 'any' && lengths.length > 1 && values.length === undefined) {
        const min = Math.min(...lengths);
        const max = Math.max(...lengths);
        const target = { short: min, medium: (min + max) / 2, long: max }[lengthPref];
        evaluated.forEach((e) => {
            if (typeof e.row.m.length === 'number' && max > min) e.score += (Math.abs(e.row.m.length - target) / (max - min)) * 0.8;
        });
    }

    const eligible = evaluated.filter((e) => e.reasons.length === 0).sort((a, b) => a.score - b.score);
    const rejected = evaluated.filter((e) => e.reasons.length > 0).map((e) => ({ size: e.row.size, reasons: e.reasons }));

    if (eligible.length === 0) {
        return {
            status: 'no_match',
            message: 'None of the sizes in this product’s chart fit these measurements reliably. Please double-check your measurements, or try a different style.',
            rejected,
            notes,
        };
    }

    const best = eligible[0];
    const second = eligible[1];
    // Alternative: a close runner-up, or — when the best size is sold out — the best size that is in stock.
    let alt = second && second.score - best.score <= 2.5 ? second : null;
    if (best.row.available === false) {
        alt = eligible.find((e) => e !== best && e.row.available !== false) || null;
    }
    const alternative = alt ? summarise(alt, chart, best) : null;

    if (chart.measures.includes('length') && values.length === undefined && input.mode === 'body') {
        notes.push('Length depends on your height — compare the garment length with a piece you own.');
    }
    if (values.shoulder === undefined && chart.measures.includes('shoulder')) {
        notes.push('Add your shoulder width for a more precise recommendation.');
    }

    return { status: 'ok', recommended: summarise(best, chart), alternative, rejected, notes };
}

// ---------------------------------------------------------------- Evaluators

function easeTargets(chart, fit) {
    const adjust = STRETCH_ADJUST[chart.stretch] ?? 0;
    const ideal = {};
    for (const k of CIRCUMFERENCES) ideal[k] = IDEAL_EASE[fit][k] + adjust;
    const min = MIN_EASE[chart.stretch] || MIN_EASE.none;
    const max = ['kurta', 'dress'].includes(chart.category) || chart.cut === 'relaxed' ? MAX_EASE_FLARED : MAX_EASE;
    return { ideal, min, max };
}

/** Body measurements against finished-garment dimensions: ease = garment − body. */
function evaluateGarment(chart, row, values, fit) {
    const { ideal, min, max } = easeTargets(chart, fit);
    const reasons = [];
    const details = [];
    let score = 0;

    for (const k of CIRCUMFERENCES) {
        const garment = row.m[k];
        const body = values[k];
        if (typeof garment !== 'number' || body === undefined) continue;
        const ease = garment - body;
        details.push({ measure: k, you: body, garment, diff: ease });
        if (ease < min[k]) reasons.push(`Too tight at the ${k} (only ${round1(ease)} in of room).`);
        else if (ease > max[k]) reasons.push(`Too loose at the ${k} (${round1(ease)} in of extra room).`);
        score += Math.abs(ease - ideal[k]) * (WEIGHT[k] ?? 0.5);
    }

    score += shoulderPenalty(row, values, details, reasons);
    if (typeof row.m.length === 'number') details.push({ measure: 'length', garment: row.m.length, you: values.length, diff: values.length !== undefined ? row.m.length - values.length : null });

    return { row, reasons, details, score, fitLabel: fitLabelFromEase(details, ideal, chart) };
}

/** Body measurements against body-size ranges (ease is already built into the size). */
function evaluateBodyRange(chart, row, values, fit) {
    const reasons = [];
    const details = [];
    const tolerance = chart.tolerance ?? 0.5;
    const target = { fitted: 0.75, regular: 0.5, relaxed: 0.25 }[fit];
    let score = 0;
    let positions = [];

    for (const k of [...CIRCUMFERENCES, 'shoulder']) {
        const range = row.m[k];
        const body = values[k];
        if (!isRange(range) || body === undefined) continue;
        const [lo, hi] = range;
        details.push({ measure: k, you: body, range: [lo, hi] });

        if (body < lo - tolerance) {
            reasons.push(`Too big at the ${k} (size made for ${round1(lo)}–${round1(hi)} in).`);
        } else if (body > hi + tolerance) {
            reasons.push(`Too small at the ${k} (size made for ${round1(lo)}–${round1(hi)} in).`);
        } else if (body < lo || body > hi) {
            score += 1.5 * (WEIGHT[k] ?? 0.5); // just outside the range, within tolerance
            positions.push(body < lo ? 0 : 1);
        } else {
            const p = hi > lo ? (body - lo) / (hi - lo) : 0.5;
            positions.push(p);
            score += Math.abs(p - target) * 0.5 * (WEIGHT[k] ?? 0.5);
        }
    }

    const avg = positions.length ? positions.reduce((a, b) => a + b, 0) / positions.length : 0.5;
    const fitLabel = avg > 0.8 ? 'Close fit' : avg < 0.2 ? 'Relaxed fit' : 'Regular fit';
    return { row, reasons, details, score, fitLabel };
}

/** A garment the shopper owns (and likes the fit of) against finished-garment dimensions. */
function evaluateCompare(chart, row, values, fit) {
    const reasons = [];
    const details = [];
    const shift = PREF_SHIFT[fit];
    let score = 0;

    for (const k of [...CIRCUMFERENCES, 'shoulder']) {
        const garment = row.m[k];
        const yours = values[k];
        if (typeof garment !== 'number' || yours === undefined) continue;
        const diff = garment - yours;
        const [lo, hi] = COMPARE_LIMITS[k];
        details.push({ measure: k, you: yours, garment, diff });
        if (diff < lo) reasons.push(`Smaller than your garment at the ${k} by ${round1(-diff)} in.`);
        else if (diff > hi) reasons.push(`Larger than your garment at the ${k} by ${round1(diff)} in.`);
        const targetDiff = k === 'shoulder' ? 0 : shift;
        score += Math.abs(diff - targetDiff) * (WEIGHT[k] ?? 0.6);
    }

    if (typeof row.m.length === 'number' && values.length !== undefined) {
        const diff = row.m.length - values.length;
        details.push({ measure: 'length', you: values.length, garment: row.m.length, diff });
        score += Math.abs(diff) * 0.3;
    }

    const main = details.find((d) => d.measure !== 'shoulder' && d.measure !== 'length');
    const rel = main ? main.diff : 0;
    const fitLabel = rel < -0.5 ? 'Slightly closer than your garment' : rel > 1 ? 'Slightly looser than your garment' : 'Similar to your garment';
    return { row, reasons, details, score, fitLabel };
}

function shoulderPenalty(row, values, details, reasons) {
    const garment = row.m.shoulder;
    const body = values.shoulder;
    if (typeof garment !== 'number' || body === undefined) return 0;
    const diff = garment - body;
    details.push({ measure: 'shoulder', you: body, garment, diff });
    if (diff < -1) {
        reasons.push(`Too narrow at the shoulder by ${round1(-diff)} in.`);
        return 0;
    }
    if (diff < 0) return Math.abs(diff) * 0.8;
    return diff > 1.5 ? (diff - 1.5) * 0.6 : 0;
}

function fitLabelFromEase(details, ideal) {
    const bust = details.find((d) => d.measure === 'bust') || details.find((d) => CIRCUMFERENCES.includes(d.measure));
    if (!bust) return 'Regular fit';
    const ease = bust.diff;
    const k = bust.measure;
    const regularIdeal = ideal[k];
    if (ease < regularIdeal - 1.5) return 'Close fit';
    if (ease > regularIdeal + 1.5) return 'Relaxed fit';
    return 'Regular fit';
}

function summarise(e, chart, relativeTo = null) {
    const out = {
        size: e.row.size,
        available: e.row.available !== false,
        fitLabel: e.fitLabel,
        score: Math.round(e.score * 100) / 100,
        details: e.details.map((d) => ({ ...d, label: LABELS[d.measure] })),
        basis: chart.type === 'body' ? 'body size chart' : 'garment measurements',
    };
    if (relativeTo) {
        const a = e.details.find((d) => d.measure === 'bust') || e.details[0];
        const b = relativeTo.details.find((d) => d.measure === a?.measure);
        if (a && b && typeof a.garment === 'number' && typeof b.garment === 'number') {
            out.comparedToRecommended = a.garment > b.garment ? 'a little looser' : 'a little closer';
        } else if (a && b && a.range && b.range) {
            out.comparedToRecommended = a.range[0] > b.range[0] ? 'a little looser' : 'a little closer';
        }
    }
    return out;
}

/**
 * How one specific size compares (for "Compare another size"), including why it was rejected.
 * @returns {null | { size, available, fits, reasons, fitLabel, details }}
 */
export function explainSize(chart, input, size) {
    if (!chart || !Array.isArray(chart.rows)) return null;
    const row = chart.rows.find((r) => r.size === size);
    if (!row || (input.mode === 'garment' && chart.type !== 'garment')) return null;
    const { values, errors } = validate(chart, input);
    if (Object.keys(errors).length) return null;
    const fit = IDEAL_EASE[input.fit] ? input.fit : 'regular';
    const e = input.mode === 'garment' ? evaluateCompare(chart, row, values, fit)
        : chart.type === 'body' ? evaluateBodyRange(chart, row, values, fit) : evaluateGarment(chart, row, values, fit);
    return {
        size,
        available: row.available !== false,
        fits: e.reasons.length === 0,
        reasons: e.reasons,
        fitLabel: e.fitLabel,
        details: e.details.map((d) => ({ ...d, label: LABELS[d.measure] })),
    };
}
