<script type="text/javascript">
    //sends the buyer to the payment gateway from the response of pay_invoice/init_online_payment (also store/place_order)
    //returns false when the response has nowhere to go
    window.redirectToPaymentGateway = function(response) {
        if (response.success && response.checkout_url) {
            window.location.href = response.checkout_url;
            return true;
        } else if (response.success && response.checkout_form && response.checkout_form.action) {
            //the gateway takes a form post (ex: paytm), all the fields are prepared and signed on the server
            var $gatewayForm = $("<form method='post'></form>").attr("action", response.checkout_form.action);
            $.each(response.checkout_form.fields || {}, function(name, value) {
                $gatewayForm.append($("<input type='hidden' />").attr("name", name).val(value));
            });
            $("body").append($gatewayForm);
            $gatewayForm.trigger("submit");
            return true;
        }

        return false;
    };
</script>
