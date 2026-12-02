/**
 * Alpine component shared by the lens and options steps of the glasses
 * configurator.
 *
 * It only mirrors the live summary while the customer picks options — the
 * amount actually charged is always recomputed server-side from the lens
 * catalogue when the step is submitted and again at checkout.
 *
 * @param {{
 *   framePrice?: number,
 *   quantity?: number,
 *   typePrice?: number,
 *   selectedType?: number,
 *   typePrices?: Record<string, number>,
 *   typeNames?: Record<string, string>,
 *   materialPrices?: Record<string, number>,
 *   selectedMaterial?: number,
 *   coatingPrices?: Record<string, number>,
 *   selectedCoatings?: Array<number|string>
 * }} props
 */
export function lensConfigurator(props) {
    const input = props || {};

    const priceMap = (source) => {
        const map = {};

        Object.entries(source || {}).forEach(([key, value]) => {
            map[Number(key)] = Number(value) || 0;
        });

        return map;
    };

    const typePrices = priceMap(input.typePrices);
    const materialPrices = priceMap(input.materialPrices);
    const coatingPrices = priceMap(input.coatingPrices);

    const selectedType = Number(input.selectedType) || 0;
    const typePrice = Number(input.typePrice) || typePrices[selectedType] || 0;

    return {
        framePrice: Number(input.framePrice) || 0,
        quantity: Math.max(1, Number(input.quantity) || 1),

        typePrices,
        typeNames: input.typeNames || {},
        materialPrices,
        coatingPrices,

        selectedType,
        typePrice,

        selectedMaterial: Number(input.selectedMaterial) || 0,
        selectedCoatings: Array.isArray(input.selectedCoatings)
            ? input.selectedCoatings.map((id) => Number(id) || 0).filter((id) => id > 0)
            : [],

        get typeName() {
            return this.typeNames[this.selectedType] || '';
        },

        get materialPrice() {
            return materialPrices[this.selectedMaterial] || 0;
        },

        get coatingsPrice() {
            return this.selectedCoatings.reduce(
                (sum, id) => sum + (coatingPrices[Number(id)] || 0),
                0,
            );
        },

        get lensUnit() {
            return this.typePrice + this.materialPrice + this.coatingsPrice;
        },

        get unitTotal() {
            return this.framePrice + this.lensUnit;
        },

        get total() {
            return this.unitTotal * this.quantity;
        },

        money(value) {
            const amount = Math.max(0, Math.round(Number(value) || 0));

            return new Intl.NumberFormat('fa-IR').format(amount);
        },
    };
}
