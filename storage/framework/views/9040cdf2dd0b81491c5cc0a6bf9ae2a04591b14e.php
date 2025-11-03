<div class="tab-pane" id="pois_tab">
    <div class="tab-pane-header">
        <div class="form">
            <div class="input-group">
                <div class="form-group search">
                    <?php echo Form::text('search', null, ['class' => 'form-control', 'placeholder' => trans('front.search'), 'autocomplete' => 'off']); ?>

                </div>
                <?php if(Auth::User()->perm('poi', 'edit')): ?>
                    <div class="input-group-btn">
                        <a href="javascript:" class="btn btn-default" data-url="<?php echo e(route('pois.index_modal'), false); ?>" data-modal="pois_modal">
                            <i class="icon edit"></i>
                        </a>

                        <a href="javascript:" class="btn btn-primary" type="button" onClick="app.pois.create();">
                            <i class="icon add"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="tab-pane-body">
        <div id="ajax-map-icons"></div>
    </div>
</div>

<div class="tab-pane" id="pois_create"></div>

<div class="tab-pane" id="pois_edit"></div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Objects/tabs/pois.blade.php ENDPATH**/ ?>