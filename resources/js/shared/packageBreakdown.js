// Miqdorni "коробка + штук" ko'rinishida rus tilida formatlash.
// PHP tarafdagi Good::formatPackageBreakdown() bilan bir xil mantiq.

function pluralizeBox(count) {
    const mod10 = count % 10
    const mod100 = count % 100

    if (mod10 === 1 && mod100 !== 11) {
        return 'коробка'
    }

    if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) {
        return 'коробки'
    }

    return 'коробок'
}

// PHP round($x, 2) (half away from zero) bilan mos yaxlitlash.
// Masshtablangan qiymatga kichik fuzz qo'shib, 2.675/10.555 kabi holatlarni to'g'ri yaxlitlaydi.
function roundTo2(n) {
    return Math.round(n * 100 + (n >= 0 ? 1e-6 : -1e-6)) / 100
}

function formatUnitsQuantity(amount) {
    if (Math.floor(amount) === amount) {
        return String(Math.trunc(amount))
    }

    return String(parseFloat(amount.toFixed(2)))
}

// units_per_package=6, amount=20 -> "3 коробки + 2 шт"
export function formatPackageBreakdown(amount, unitsPerPackage) {
    // amount decimal(12,2) — 2 kasrgacha yaxlitlaymiz, PHP mirror bilan bir xil bo'lishi uchun
    amount = roundTo2(parseFloat(amount) || 0)
    const units = parseInt(unitsPerPackage) || 0

    if (units < 1) {
        return `${formatUnitsQuantity(amount)} шт`
    }

    const boxes = Math.floor(amount / units)
    const remainder = roundTo2(amount - boxes * units)

    const parts = []

    if (boxes > 0) {
        parts.push(`${boxes} ${pluralizeBox(boxes)}`)
    }

    if (remainder > 0 || boxes === 0) {
        parts.push(`${formatUnitsQuantity(remainder)} шт`)
    }

    return parts.join(' + ')
}
