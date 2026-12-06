// ひびストア 共通の JS（2020/04〜）
$(function () {
    // カートに入れるボタンの二度押し防止
    $('form').on('submit', function () {
        $(this).find('button[type=submit]').prop('disabled', true);
    });
});
