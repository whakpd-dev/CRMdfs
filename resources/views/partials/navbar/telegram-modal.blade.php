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
                <div class="mt-4" id="tokenContainer">
                    <p class="text-muted">Нажмите кнопку, чтобы сгенерировать одноразовый код привязки:</p>
                    <div class="d-flex justify-content-center pt-2 ">
                        <button class="btn btn-info mb-3 text-white" id="generateTokenBtn">
                            <i data-feather="key" class="mr-2"></i>Сгенерировать код
                        </button>
                    </div>

                    <div id="tokenDisplay" style="display: none;">
                        <p class="text-muted">После перехода в бот, отправьте ему следующую команду:</p>
                        <div class="input-group">
                            <input type="text" class="form-control" value="" id="bindCommand" readonly>
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" onclick="copyBindCommand()">
                                    <i class="icon-sm" data-feather="copy"></i>
                                </button>
                            </div>
                        </div>
                        <small class="form-text text-muted">Нажмите на кнопку справа, чтобы скопировать команду</small>
                        <div class="mt-2">
                            <small class="text-danger">Код действителен в течение 60 минут и может быть использован
                                только один раз.</small>
                        </div>
                    </div>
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
        document.addEventListener('DOMContentLoaded', function() {
            const generateTokenBtn = document.getElementById('generateTokenBtn');
            const tokenDisplay = document.getElementById('tokenDisplay');
            const bindCommand = document.getElementById('bindCommand');

            generateTokenBtn.addEventListener('click', function() {
                generateTokenBtn.disabled = true;
                generateTokenBtn.innerHTML = '<i data-feather="loader" class="mr-2"></i>Генерация...';
                feather.replace();

                fetch('{{ route('telegram.generate-link') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            bindCommand.value = '/bind ' + data.token;
                            tokenDisplay.style.display = 'block';
                            generateTokenBtn.innerHTML =
                                '<i data-feather="refresh-cw" class="mr-2"></i>Сгенерировать новый код';
                            generateTokenBtn.disabled = false;
                            feather.replace();
                        } else {
                            alert('Ошибка при генерации кода. Пожалуйста, попробуйте еще раз.');
                            generateTokenBtn.innerHTML =
                                '<i data-feather="key" class="mr-2"></i>Сгенерировать код';
                            generateTokenBtn.disabled = false;
                            feather.replace();
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Ошибка при генерации кода. Пожалуйста, попробуйте еще раз.');
                        generateTokenBtn.innerHTML =
                            '<i data-feather="key" class="mr-2"></i>Сгенерировать код';
                        generateTokenBtn.disabled = false;
                        feather.replace();
                    });
            });
        });

        function copyBindCommand() {
            var commandInput = document.getElementById('bindCommand');
            commandInput.select();
            document.execCommand('copy');

            // Show feedback
            var button = commandInput.nextElementSibling.querySelector('button');
            var originalHtml = button.innerHTML;
            button.innerHTML = '<i data-feather="check" class="icon-sm"></i>';
            feather.replace();

            setTimeout(function() {
                button.innerHTML = originalHtml;
                feather.replace();
            }, 2000);
        }
    </script>
@endpush
