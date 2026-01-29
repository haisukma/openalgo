<form action="{{ route('notification.update', $notification->id) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="modal-body">
        <div class="row">
            <div class="form-group col-md-6">
                <label for="name" class="form-label">{{ __('Module') }}</label>
                <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $notification->name) }}" required readonly>
            </div>

            <div class="form-group col-md-6">
                <label for="subject" class="form-label">{{ __('Subject') }}</label>
                <input type="text" id="subject" name="subject" class="form-control" placeholder="{{ __('Enter Subject') }}" value="{{ old('subject', $notification->subject) }}" required>
            </div>

            <div class="form-group col-md-12">
                <label for="message" class="form-label">{{ __('User Message') }}</label>
                <textarea name="message" id="message" class="form-control" rows="5">{{ old('message', $notification->message) }}</textarea>
            </div>

            <div class="form-group col-md-12">
                <label class="form-label">{{ __('Enabled Email Notification') }}</label>
                <input type="hidden" name="enabled_email" value="0">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="flexSwitchCheckChecked" name="enabled_email" value="1" {{ $notification->enabled_email == 1 ? 'checked' : '' }}>
                    <label class="form-check-label" for="flexSwitchCheckChecked"></label>
                </div>
            </div>

            <div class="form-group col-md-12">
                <h4 class="mb-0">{{ __('Shortcodes') }}</h4>
                <p>{{ __('Click to add below shortcodes and insert in your Message') }}</p>

                @php
                $i = 0;
                @endphp

                @if (!empty($notification->short_code) && is_array($notification->short_code))
                <section class="sortcode_var" style="display: {{ $i == 0 ? 'block' : 'none' }};">
                    @foreach ($notification->short_code as $item)
                    <a href="javascript:void(0);">
                        <span class="badge bg-light-primary rounded-pill f-14 px-2 sort_code_click m-2" data-val="{{ $item }}">
                            {{ $item }}
                        </span>
                    </a>
                    @endforeach
                </section>
                @else
                <p>{{ __('No shortcodes available for this notification.') }}</p>
                @endif
            </div>
        </div>
    </div>

    <div class="modal-footer">
        <button type="submit" class="btn btn-secondary">{{ __('Update') }}</button>
    </div>
</form>
<script>
    $(document).ready(function() {
        $('.module').trigger('change');
    });

    $(document).on('change', '.module', function() {
        var modd = $('.module').val();
        $('.sortcode_var').hide();
        $('.sortcode_var.' + modd).show();

        var subject = $('.sortcode_tm.' + modd).attr('data-subject');
        $('.subject').val(subject);

        var templete = $('.sortcode_tm.' + modd).attr('data-templete');
        $('#message').html(templete);
    });

    var CKEDITORsd = ClassicEditor
        .create(document.querySelector('#message'), {})
        .then(editor => {
            window.editor = editor;
            editorInstance = editor;

            $(document).on('click', '.sort_code_click', function() {
                var val = $(this).attr('data-val');
                editor.model.change(writer => {
                    const viewFragment = editor.data.processor.toView(val);
                    const modelFragment = editor.data.toModel(viewFragment);
                    editor.model.insertContent(modelFragment);
                });
            });

            $(document).on('change', '.module', function() {
                var modd = $('.module').val();
                var templete = $('.sortcode_tm.' + modd).attr('data-templete');
                editorInstance.setData(templete);
            });
        })
        .catch(error => {
            console.log(error);
        });
</script>
