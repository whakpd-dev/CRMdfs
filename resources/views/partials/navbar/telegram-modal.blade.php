<!-- Telegram Binding Modal -->
<div class="modal fade" id="bindTelegramModal" tabindex="-1" role="dialog" aria-labelledby="bindTelegramModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bindTelegramModalLabel">Привязка Telegram аккаунта</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Для привязки Telegram аккаунта к вашему профилю, перейдите в бот и следуйте инструкциям:</p>
                <div class="text-center mt-3">
                    <a href="https://t.me/TaskerMainBot" target="_blank" class="btn btn-primary">
                        <i data-feather="send" class="mr-2"></i>Перейти в бот @TaskerMainBot
                    </a>
                </div>
                <div class="mt-4">
                    <p class="text-muted">После перехода в бот, отправьте ему следующую команду:</p>
                    <div class="input-group">
                        <input type="text" class="form-control" value="/bind {{ auth()->id() }}" id="bindCommand"
                            readonly>
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="button" onclick="copyBindCommand()">
                                <i class="icon-sm" data-feather="copy"></i>



                            </button>
                        </div>
                    </div>
                    <small class="form-text text-muted">Нажмите на кнопку справа, чтобы скопировать команду</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Закрыть</button>
            </div>
        </div>
    </div>
</div>

@push('js')
    <script>
        function copyBindCommand() {
            var commandInput = document.getElementById('bindCommand');
            commandInput.select();
            document.execCommand('copy');

            // Show feedback
            var button = commandInput.nextElementSibling.querySelector('button');
            var originalHtml = button.innerHTML;
            button.innerHTML = '<i data-feather="check"></i>';
            feather.replace();

            setTimeout(function() {
                button.innerHTML = originalHtml;
                feather.replace();
            }, 2000);
        }
    </script>
@endpush
