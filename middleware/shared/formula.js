import * as math from 'mathjs';

/**
 * Evaluate a math formula with variable `x` using mathjs.
 * Supports: +, -, *, /, (), ^, sqrt, etc.
 * Returns the rawValue if formula is empty or invalid.
 */
export function applyFormula(rawValue, formula) {
    if (!formula || typeof formula !== 'string' || formula.trim() === '') {
        return rawValue;
    }

    try {
        // Compile the expression
        const compiled = math.compile(formula);
        // Evaluate with x = rawValue
        const result = compiled.evaluate({ x: rawValue });

        return (typeof result === 'number' && isFinite(result)) ? result : rawValue;
    } catch (err) {
        // Fallback to rawValue if there's any parsing or evaluation error
        return rawValue;
    }
}
