<?php
function render_medical_disclaimer() { ?>
    <div class="alert alert-warning" role="alert">
        <strong>Medical notice:</strong> Information in this app is still
        awaiting medical confirmation and is not a replacement for
        professional medical advice, diagnosis, or treatment. Always consult
        a qualified healthcare provider before making any medical decision.
    </div>
<?php }

function render_adverse_event_disclaimer() { ?>
    <div class="alert alert-info" role="alert">
        <strong>Please note:</strong> An adverse event report does not mean
        the drug caused, or will cause, the reported event. Reports can
        reflect coincidence, underlying conditions, or other medications.
    </div>
<?php }
