<?php

if (get_setting("csrf_protection")) {
    ?>
    <script>

        var data = {};
        data[AppHelper.csrfTokenName] = AppHelper.csrfHash;
        $.ajaxSetup({
            data: data,
            headers: {"X-CSRF-TOKEN": AppHelper.csrfHash} //the data gets replaced when a request has it's own string/FormData data, the header is always sent
        });
    </script>
    <?php

}