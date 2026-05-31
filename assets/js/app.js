$(function () {
    $(document).on('input', '.item-qty, .item-diskon, .item-harga, #voucher, #uang_tunai', function () {
        calculateTransaction();
    });

    $('#add-item').on('click', function () {
        const template = $('#transaction-item-template').html();
        $('#transaction-items').append(template);
    });

    $(document).on('click', '.remove-item', function () {
        $(this).closest('.transaction-item').remove();
        calculateTransaction();
    });

    $(document).on('change', '.menu-select', function () {
        const price = parseFloat($(this).find(':selected').data('harga') || 0);
        $(this).closest('.transaction-item').find('.item-harga').val(price);
        calculateTransaction();
    });

    function calculateTransaction() {
        let subtotal = 0;

        $('.transaction-item').each(function () {
            const qty = parseFloat($(this).find('.item-qty').val() || 0);
            const harga = parseFloat($(this).find('.item-harga').val() || 0);
            const diskon = parseFloat($(this).find('.item-diskon').val() || 0);
            const lineSubtotal = Math.max((qty * harga) - diskon, 0);

            $(this).find('.item-subtotal-text').text(formatRupiah(lineSubtotal));
            subtotal += lineSubtotal;
        });

        const ppn = subtotal * 0.11;
        const voucher = parseFloat($('#voucher').val() || 0);
        const total = Math.max((subtotal + ppn) - voucher, 0);
        const cash = parseFloat($('#uang_tunai').val() || 0);
        const change = cash - total;
        const points = Math.floor(total / 10000);

        $('#preview-subtotal').text(formatRupiah(subtotal));
        $('#preview-ppn').text(formatRupiah(ppn));
        $('#preview-total').text(formatRupiah(total));
        $('#preview-kembalian').text(formatRupiah(change > 0 ? change : 0));
        $('#preview-poin').text(points);
    }

    function formatRupiah(value) {
        return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value);
    }

    calculateTransaction();
});
