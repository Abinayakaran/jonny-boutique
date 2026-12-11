// Run with: npm run test:js   (node --test, no dependencies)
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { recommend, validate, toInches, display } from './engine.js';

/** Illustrative kurta chart from the brief (garment dimensions, inches, low stretch). */
const kurta = (overrides = {}) => ({
    type: 'garment',
    category: 'kurta',
    cut: 'regular',
    stretch: 'low',
    tolerance: 0.5,
    required: ['bust', 'waist', 'hip'],
    measures: ['bust', 'waist', 'hip', 'shoulder', 'length'],
    rows: [
        { size: 'S', available: true, m: { bust: 37, waist: 31, hip: 41, shoulder: 14, length: 41 } },
        { size: 'M', available: true, m: { bust: 40, waist: 34, hip: 44, shoulder: 14.7, length: 42 } },
        { size: 'L', available: true, m: { bust: 43, waist: 37, hip: 47, shoulder: 15.4, length: 43 } },
        { size: 'XL', available: true, m: { bust: 46, waist: 40, hip: 50, shoulder: 16.2, length: 44 } },
    ],
    ...overrides,
});

const body = (values, extra = {}) => ({ mode: 'body', unit: 'in', fit: 'regular', length: 'any', values, ...extra });

test('recommends M for the brief example (36/30/39 in, regular fit)', () => {
    const r = recommend(kurta(), body({ bust: '36', waist: '30', hip: '39' }));
    assert.equal(r.status, 'ok');
    assert.equal(r.recommended.size, 'M');
    assert.equal(r.recommended.fitLabel, 'Regular fit');
    const bust = r.recommended.details.find((d) => d.measure === 'bust');
    assert.deepEqual([bust.you, bust.garment, bust.diff], [36, 40, 4]);
});

test('product-specific chart changes the result for identical measurements', () => {
    const measurements = body({ bust: '36', waist: '30', hip: '39' });
    const roomier = kurta({
        rows: kurta().rows.map((r) => ({ ...r, m: { ...r.m, bust: r.m.bust + 3, waist: r.m.waist + 3, hip: r.m.hip + 3 } })),
    });
    assert.equal(recommend(kurta(), measurements).recommended.size, 'M');
    assert.equal(recommend(roomier, measurements).recommended.size, 'S');
});

test('fit preference shifts the ranking but never overrides a hard failure', () => {
    const m = { bust: '36', waist: '30', hip: '39' };
    assert.equal(recommend(kurta(), body(m, { fit: 'fitted' })).recommended.size, 'S');
    assert.equal(recommend(kurta(), body(m, { fit: 'regular' })).recommended.size, 'M');
    const between = { bust: '37.5', waist: '31.5', hip: '40.5' };
    assert.equal(recommend(kurta(), body(between, { fit: 'regular' })).recommended.size, 'M');
    assert.equal(recommend(kurta(), body(between, { fit: 'relaxed' })).recommended.size, 'L');

    // 36.5 in bust: S has only 0.5 in ease, below the 0.5 minimum? (37 - 36.5 = 0.5 → allowed at low stretch)
    // 37 in bust: S has 0 ease → too tight, so even "fitted" must not pick S.
    const tight = recommend(kurta(), body({ bust: '37', waist: '30', hip: '39' }, { fit: 'fitted' }));
    assert.notEqual(tight.recommended.size, 'S');
    assert.ok(tight.rejected.find((x) => x.size === 'S').reasons[0].includes('Too tight at the bust'));
});

test('centimetres give the same answer as inches', () => {
    const inches = recommend(kurta(), body({ bust: '36', waist: '30', hip: '39' }));
    const cm = recommend(kurta(), body({ bust: String(36 * 2.54), waist: String(30 * 2.54), hip: String(39 * 2.54) }, { unit: 'cm' }));
    assert.equal(cm.recommended.size, inches.recommended.size);
    assert.equal(toInches(91.44, 'cm').toFixed(2), '36.00');
    assert.equal(display(36, 'cm'), 91);
});

test('missing required inputs and out-of-range values are rejected with helpful errors', () => {
    const missing = recommend(kurta(), body({ bust: '36', waist: '' }));
    assert.equal(missing.status, 'invalid');
    assert.match(missing.errors.waist, /needed/);
    assert.match(missing.errors.hip, /needed/);

    const wrongUnit = recommend(kurta(), body({ bust: '92', waist: '76', hip: '99' })); // cm typed as inches
    assert.equal(wrongUnit.status, 'invalid');
    assert.match(wrongUnit.errors.bust, /between/);

    const nonsense = validate(kurta(), body({ bust: 'abc', waist: '30', hip: '39' }));
    assert.match(nonsense.errors.bust, /number/);
    assert.equal(nonsense.values.waist, 30);
});

test('no unsafe recommendation when every size fails', () => {
    const r = recommend(kurta(), body({ bust: '48', waist: '44', hip: '52' }));
    assert.equal(r.status, 'no_match');
    assert.equal(r.recommended, undefined);
    assert.equal(r.rejected.length, 4);

    const tiny = recommend(kurta(), body({ bust: '28', waist: '22', hip: '30' }));
    assert.equal(tiny.status, 'no_match');
    assert.match(tiny.rejected[0].reasons.join(' '), /Too loose/);
});

test('a sold-out best size is reported, not silently swapped', () => {
    const chart = kurta();
    chart.rows[1].available = false; // M sold out
    const r = recommend(chart, body({ bust: '36', waist: '30', hip: '39' }));
    assert.equal(r.recommended.size, 'M');
    assert.equal(r.recommended.available, false);
    assert.ok(r.alternative, 'offers a clearly labelled alternative');
    assert.notEqual(r.alternative.size, 'M');
});

test('narrow shoulders are a hard failure; shoulder is optional', () => {
    const r = recommend(kurta(), body({ bust: '36', waist: '30', hip: '39', shoulder: '16' }));
    assert.ok(r.rejected.find((x) => x.size === 'M').reasons.some((s) => s.includes('shoulder')));
    assert.notEqual(r.recommended.size, 'M');
    assert.ok(recommend(kurta(), body({ bust: '36', waist: '30', hip: '39' })).notes.some((n) => n.includes('shoulder')));
});

test('garment comparison mode doubles flat widths and keeps shoulder/length linear', () => {
    // A well-fitting kurta measured flat: 20 / 17 / 22 → 40 / 34 / 44 around = size M exactly.
    const r = recommend(kurta(), { mode: 'garment', unit: 'in', fit: 'regular', values: { bust: '20', waist: '17', hip: '22', shoulder: '14.7', length: '42' } });
    assert.equal(r.status, 'ok');
    assert.equal(r.recommended.size, 'M');
    assert.equal(r.recommended.fitLabel, 'Similar to your garment');
    assert.equal(r.recommended.details.find((d) => d.measure === 'length').diff, 0);

    const tooBig = recommend(kurta(), { mode: 'garment', unit: 'in', values: { bust: '26', waist: '24', hip: '28' } });
    assert.equal(tooBig.status, 'no_match');
});

test('garment comparison is refused for body-range charts', () => {
    const r = recommend(bodyChart(), { mode: 'garment', unit: 'in', values: { bust: '18', waist: '15', hip: '20' } });
    assert.equal(r.status, 'unavailable');
});

function bodyChart() {
    return {
        type: 'body',
        category: 'dress',
        cut: 'regular',
        stretch: 'none',
        tolerance: 0.5,
        required: ['bust', 'waist', 'hip'],
        measures: ['bust', 'waist', 'hip'],
        rows: [
            { size: 'S', available: true, m: { bust: [32, 34], waist: [26, 28], hip: [35, 37] } },
            { size: 'M', available: true, m: { bust: [34, 36], waist: [28, 30], hip: [37, 39] } },
            { size: 'L', available: true, m: { bust: [36, 38], waist: [30, 32], hip: [39, 41] } },
        ],
    };
}

test('body-range charts match ranges without adding ease again', () => {
    const r = recommend(bodyChart(), body({ bust: '35', waist: '29', hip: '38' }));
    assert.equal(r.recommended.size, 'M');
    assert.equal(r.recommended.basis, 'body size chart');
});

test('boundary sizes: tolerance allows a small overshoot, beyond it the size is rejected', () => {
    // 38.4 bust is within L (36–38) + 0.5 tolerance.
    const edge = recommend(bodyChart(), body({ bust: '38.4', waist: '31', hip: '40' }));
    assert.equal(edge.recommended.size, 'L');
    // 38.6 is past tolerance for every size.
    const over = recommend(bodyChart(), body({ bust: '38.6', waist: '31', hip: '40' }));
    assert.equal(over.status, 'no_match');
    // On a shared boundary (36 = top of M, bottom of L) preference decides.
    assert.equal(recommend(bodyChart(), body({ bust: '36', waist: '30', hip: '39' }, { fit: 'fitted' })).recommended.size, 'M');
    assert.equal(recommend(bodyChart(), body({ bust: '36', waist: '30', hip: '39' }, { fit: 'relaxed' })).recommended.size, 'L');
});

test('length preference nudges between otherwise similar sizes', () => {
    const chart = kurta({ rows: [
        { size: 'M', available: true, m: { bust: 40, waist: 34, hip: 44, length: 38 } },
        { size: 'M-Tall', available: true, m: { bust: 40, waist: 34, hip: 44, length: 44 } },
    ] });
    const m = { bust: '36', waist: '30', hip: '39' };
    assert.equal(recommend(chart, body(m, { length: 'short' })).recommended.size, 'M');
    assert.equal(recommend(chart, body(m, { length: 'long' })).recommended.size, 'M-Tall');
});

test('empty chart → fit check unavailable', () => {
    assert.equal(recommend({ rows: [] }, body({})).status, 'unavailable');
    assert.equal(recommend(null, body({})).status, 'unavailable');
});

test('explainSize describes any size, including rejected ones', async () => {
    const { explainSize } = await import('./engine.js');
    const input = body({ bust: '36', waist: '30', hip: '39' });
    const s = explainSize(kurta(), input, 'S');
    assert.equal(s.fits, true);
    const xl = explainSize(kurta(), body({ bust: '30', waist: '24', hip: '33' }), 'XL');
    assert.equal(xl.fits, false);
    assert.match(xl.reasons[0], /Too loose/);
    assert.equal(explainSize(kurta(), input, 'XXS'), null);
});
