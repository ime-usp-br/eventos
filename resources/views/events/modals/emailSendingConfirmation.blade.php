<div class="modal fade" id="{{ 'emailSendingConfirmationModal' . $eventoID  }}"
    tabindex="-1" role="dialog" aria-modal="true"
    aria-labelledby="{{ 'emailSendingConfirmationModalTitle' . $eventoID }}"
>
   <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="{{ 'emailSendingConfirmationModalTitle' . $eventoID }}">Sistema de Eventos</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar confirmação de validação">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="custom-form-group">
                    <div class="col-12">
                        <label>Deseja que o usuário {{$evento->criador->name}} receba um e-mail informando sobre a aprovação do evento?</label>   
                    </div> 
                </div>
            </div>
            <div class="modal-footer">
                <form method="POST"  action="{{ route('events.validate',['event'=>$eventoID,'sendUserEmail'=>1]) }}" style="display: inline;">
                    @csrf
                    @method('put')
                    <button class="btn btn-outline-success btn-sm" type="submit"
                        data-submit-guard aria-label="Confirmar validação e enviar e-mail para {{ $evento->criador->name }}">
                        Sim
                    </button>
                </form>
                <form method="POST"  action="{{ route('events.validate',['event'=>$eventoID,'sendUserEmail'=>0]) }}" style="display: inline;">
                    @csrf
                    @method('put')
                    <button class="btn btn-outline-danger btn-sm" type="submit"
                        data-submit-guard aria-label="Confirmar validação sem enviar e-mail para {{ $evento->criador->name }}">
                        Não
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
