<div class="tab-pane-header">
    <div class="form">
        <div class="input-group">
            <div class="form-group search">
                <?php echo Form::text('search', null, ['class' => 'form-control', 'id' => 'events_search_field', 'placeholder' => trans('front.search'), 'autocomplete' => 'off']); ?>

            </div>
            <span class="input-group-btn">

                <button class="btn btn-default" type="button"  data-url="<?php echo \Tobuli\Lookups\Tables\EventsLookupTable::route('index'); ?>" data-modal="events_lookup">
                    <i class="icon lookup"></i>
                </button>

                <?php if(Auth::user()->perm('events', 'remove')): ?>
                    <button class="btn btn-default" type="button" data-url="<?php echo route('events.do_destroy'); ?>" data-modal="events_do_destroy">
                        <i class="icon remove-all"></i>
                    </button>
                <?php endif; ?>
            </span>
        </div>
    </div>
</div>

<div class="tab-pane-body">
    <table class="table table-condensed">
        <thead>
            <tr>
                <th>
                    <div class="row">
                        <div class="col-xs-3 datetime">
                            <?php echo e(trans('front.time'), false); ?>

                        </div>
                        <div class="col-xs-4">
                            <?php echo e(trans('front.object'), false); ?>

                        </div>
                        <div class="col-xs-5">
                            <?php echo e(trans('front.event'), false); ?>

                        </div>
                    </div>
                </th>
                <th></th>
            </tr>
        </thead>

        <tbody id="ajax-events"></tbody>
    </table>
</div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Objects/tabs/events.blade.php ENDPATH**/ ?>