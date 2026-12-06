// ひびストア 共通の JS（2020/04〜）
$(function () {
    // 2022/07 ポイント2倍デーの帯（5・15・25日）
    var today = new Date().getDate();
    if (today % 10 == 5) {
        $('#point-day').show();
    }

    // カートに入れるボタンの二度押し防止
    $('form').on('submit', function () {
        $(this).find('button[type=submit]').prop('disabled', true);
    });
});
