export function directSale(config) {
    let nextKey = 0;
    const newLine = (line = {}) => ({
        item_id: '',
        quantity: 1,
        unit_price: '',
        ...line,
        discount_type: line.discount_type || 'percent',
        discount_value: line.discount_value ?? '',
        key: nextKey++,
    });
    const emptyItem = () => ({
        sku: '', name: '', category_id: config.greyCategoryId ?? '',
        ...(config.greyFabric ? {
            base_unit_id: config.greyUnitId ?? '',
            track_rolls: false,
            fabric: { composition: '', weave: '', width_mm: '', gsm: '' },
        } : {}),
    });
    const displayScale = config.greyFabric ? 4 : 2;

    return {
        payment: config.payment,
        paidAmount: config.paidAmount,
        overallDiscountType: config.overallDiscountType,
        overallDiscountValue: config.overallDiscountValue,
        lines: config.lines.length ? config.lines.map(newLine) : [newLine()],
        items: config.items,
        quickOpen: false,
        quickBusy: false,
        quickError: '',
        quick: emptyItem(),

        openQuick() {
            this.quickError = '';
            this.quickOpen = true;
            this.$nextTick(() => this.$refs.greyFabricSku?.focus());
        },
        canTrackGreyRolls() {
            return Boolean(config.greyMeterId) && this.quick.base_unit_id === config.greyMeterId;
        },
        add() {
            this.lines.push(newLine());
        },
        remove(index) {
            this.lines.splice(index, 1);
        },
        item(line) {
            return this.items.find((item) => String(item.id) === String(line.item_id));
        },
        unit(line) {
            return this.item(line)?.unit;
        },
        quantityStep(line) {
            const decimals = this.item(line)?.decimals ?? 0;
            return decimals ? '0.' + '0'.repeat(decimals - 1) + '1' : '1';
        },
        gross(line) {
            return ((Number(line.quantity) || 0) * (Number(line.unit_price) || 0)).toFixed(displayScale);
        },
        lineDiscount(line) {
            const gross = (Number(line.quantity) || 0) * (Number(line.unit_price) || 0);
            const value = Number(line.discount_value) || 0;
            return Math.min(gross, line.discount_type === 'percent' ? gross * value / 100 : value);
        },
        money(line) {
            return Math.max(0, Number(this.gross(line)) - this.lineDiscount(line)).toFixed(displayScale);
        },
        subtotal() {
            return this.lines.reduce((total, line) => total + Number(this.money(line)), 0);
        },
        overallDiscount() {
            const subtotal = this.subtotal();
            const value = Number(this.overallDiscountValue) || 0;
            return Math.min(subtotal, this.overallDiscountType === 'percent' ? subtotal * value / 100 : value);
        },
        total() {
            return Math.max(0, this.subtotal() - this.overallDiscount()).toFixed(displayScale);
        },
        paidNow() {
            if (this.payment === 'cash') return this.total();
            const amount = this.payment === 'partial' ? Math.max(0, Number(this.paidAmount) || 0) : 0;
            return amount.toFixed(displayScale);
        },
        remaining() {
            return Math.max(0, Number(this.total()) - Number(this.paidNow())).toFixed(displayScale);
        },
        async saveQuick() {
            if (this.quickBusy) return;
            this.quickBusy = true;
            this.quickError = '';
            try {
                const response = await fetch(config.quickUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.csrf },
                    body: JSON.stringify(this.quick),
                });
                const data = await response.json();
                if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Unable to create item.');

                const item = data.item;
                this.items.push({ ...item, label: item.sku + ' · ' + item.name });
                if (config.greyFabric) {
                    let line = this.lines.find((entry) => !entry.item_id);
                    if (!line && this.lines.length < 100) {
                        this.add();
                        line = this.lines.at(-1);
                    }
                    if (line) {
                        line.item_id = String(item.id);
                        line.quantity = '';
                        line.unit_price = '';
                    }
                } else {
                    this.lines.at(-1).item_id = String(item.id);
                }
                this.quickOpen = false;
                this.quick = emptyItem();
            } catch (error) {
                this.quickError = error.message;
            } finally {
                this.quickBusy = false;
            }
        },
    };
}
