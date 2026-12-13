(function () {
    'use strict';

    var type = document.getElementById('type_id');
    var box = document.getElementById('kinship-box');

    function sync() {
        var option = type.options[type.selectedIndex];
        box.hidden = !option || option.dataset.kinship !== '1';
    }

    type.addEventListener('change', sync);
    sync();
}());
