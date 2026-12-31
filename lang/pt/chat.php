<?php

return [

    'labels' => [
        'tampered' => 'Não é possível mostrar esta mensagem: falhou a verificação de segurança.',
        'self_read_only' => 'Mensagens guardadas é um arquivo: encaminhe para aqui as mensagens que quer guardar.',
        'writing_unavailable' => 'Ainda não é possível escrever nesta vista.',
        'only_admins_can_send' => 'Só os administradores podem enviar mensagens',
        'video_unsupported' => 'O teu navegador não suporta vídeos HTML5.',
        'validation_error' => 'Erro de validação: :error',
        'upload_failed' => 'Não foi possível carregar o ficheiro.',
        'this_app' => 'esta aplicação',
        'edited' => 'editada',
        'message_actions' => 'Ações da mensagem',
        'you_replied_to_yourself' => 'Respondeste à tua própria mensagem',
        'participant_replied_to_you' => ':sender respondeu-te',
        'participant_replied_to_themself' => ':sender respondeu à própria mensagem',
        'participant_replied_other_participant' => ':sender respondeu a :receiver',
        'you' => 'Tu',
        'user' => 'Utilizador',
        'replying_to' => 'A responder a :participant',
        'replying_to_yourself' => 'A responder à tua própria mensagem',
        'attachment' => 'Anexo',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Mensagem',
            'placeholder' => 'Mensagem',
        ],
        'media' => [
            'label' => 'Multimédia',
            'placeholder' => 'Multimédia',
        ],
        'files' => [
            'label' => 'Ficheiros',
            'placeholder' => 'Ficheiros',
        ],
    ],

    'message_groups' => [
        'today' => 'Hoje',
        'yesterday' => 'Ontem',
    ],

    'date_formats' => [
        'date' => 'd/m/Y',
        'date_time' => 'd/m/Y H:i',
    ],

    'emoji_picker' => [
        'categoriesLabel' => 'Categorias',
        'emojiUnsupportedMessage' => 'O teu navegador não suporta emojis a cores.',
        'favoritesLabel' => 'Favoritos',
        'loadingMessage' => 'A carregar…',
        'networkErrorMessage' => 'Não foi possível carregar os emojis.',
        'regionLabel' => 'Seletor de emojis',
        'searchDescription' => 'Quando aparecerem os resultados, usa as setas para cima e para baixo para navegar e prime Enter para escolher.',
        'searchLabel' => 'Pesquisar',
        'searchResultsLabel' => 'Resultados da pesquisa',
        'skinToneDescription' => 'Com o menu aberto, usa as setas para cima e para baixo para navegar e prime Enter para escolher.',
        'skinToneLabel' => 'Escolher o tom de pele (atual: {skinTone})',
        'skinTonesLabel' => 'Tons de pele',
        'skinTones' => [
            'Predefinido',
            'Claro',
            'Médio-claro',
            'Médio',
            'Médio-escuro',
            'Escuro',
        ],
        'categories' => [
            'custom' => 'Personalizados',
            'smileys-emotion' => 'Carinhas e emoticons',
            'people-body' => 'Pessoas e corpo',
            'animals-nature' => 'Animais e natureza',
            'food-drink' => 'Comida e bebida',
            'travel-places' => 'Viagens e lugares',
            'activities' => 'Atividades',
            'objects' => 'Objetos',
            'symbols' => 'Símbolos',
            'flags' => 'Bandeiras',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Copiar',
            'success_message' => 'Mensagem copiada',
            'prompt' => 'Copiar mensagem',
        ],
        'download_attachment' => [
            'label' => 'Transferir',
        ],
        'edit_message' => [
            'label' => 'Editar',
            'heading' => 'Editar mensagem',
            'save' => 'Guardar',
            'cancel' => 'Cancelar',
        ],
        'react' => [
            'label' => 'Reagir com :emoji',
        ],
        'open_group_info' => [
            'label' => 'Informações do grupo',
        ],
        'open_chat_info' => [
            'label' => 'Informações da conversa',
        ],
        'close_chat' => [
            'label' => 'Fechar conversa',
        ],
        'clear_chat' => [
            'label' => 'Limpar histórico da conversa',
            'confirmation_message' => 'Queres limpar o histórico da conversa? Só será apagado para ti. Os outros participantes continuarão a ver as mensagens.',
        ],
        'delete_chat' => [
            'label' => 'Eliminar conversa',
            'confirmation_message' => 'Queres eliminar esta conversa? Só será eliminada para ti. Os outros participantes continuarão a vê-la.',
        ],
        'delete_for_everyone' => [
            'label' => 'Eliminar para todos',
            'confirmation_message' => 'Queres continuar?',
        ],
        'delete_for_me' => [
            'label' => 'Eliminar para mim',
            'confirmation_message' => 'Queres continuar?',
        ],
        'delete_message' => [
            'label' => 'Excluir',
            'heading' => 'Excluir a mensagem?',
            'heading_many' => 'Excluir as mensagens selecionadas?',
            'also_for' => 'Excluir também para :name',
            'cancel' => 'Cancelar',
            'confirm' => 'Excluir',
            'deleted_quote' => 'Mensagem excluída',
        ],
        'forward' => [
            'label' => 'Encaminhar',
            'select' => 'Selecionar',
            'from' => 'Encaminhada de',
            'heading' => 'Encaminhar mensagens (:count)',
            'search' => 'Pesquisar conversas e pessoas',
            'saved' => 'Mensagens guardadas',
            'hide_name' => 'Ocultar o nome do remetente',
            'hide_captions' => 'Ocultar legendas',
            'comment' => 'Adicionar um comentário',
            'send' => 'Enviar',
            'sent' => 'Encaminhado. Conversas: :count',
            'file_failed' => 'Não encaminhado: este servidor não conseguiu processar um dos ficheiros.',
            'cancel' => 'Cancelar',
            'selected' => 'Selecionadas:',
        ],
        'quote' => [
            'label' => 'Citar',
            'heading' => 'Selecione o trecho a citar',
            'confirm' => 'Citar seleção',
            'cancel' => 'Cancelar',
            'jump' => 'Mostrar a mensagem citada',
        ],
        'reply' => [
            'label' => 'Responder',
        ],
        'exit_group' => [
            'label' => 'Sair do grupo',
            'confirmation_message' => 'Queres sair deste grupo?',
        ],
        'upload_file' => [
            'label' => 'Ficheiro',
        ],
        'upload_media' => [
            'label' => 'Fotografias e vídeos',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Não podes sair de uma conversa privada nem de uma conversa contigo próprio.',
        'owner_cannot_exit_conversation' => 'O proprietário não pode sair da conversa.',
        'rate_limit' => 'Demasiadas tentativas. Aguarda um pouco antes de voltares a tentar.',
        'conversation_not_found' => 'Conversa não encontrada.',
        'conversation_id_required' => 'É necessário o identificador da conversa.',
        'invalid_conversation_input' => 'Os dados da conversa são inválidos.',
        'replies_unavailable' => 'Não é possível enviar mensagens nesta conversa.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'O anexo fica oculto até aceitares este pedido.',
            'heading' => 'Pedido de mensagem',
            'description' => 'Abre a conversa e aceita o pedido para poderes responder.',
            'outgoing_notice' => 'Este pedido de mensagem ainda está pendente. O destinatário pode ler a conversa antes de participar.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Aceitar',
            ],
            'dismiss' => [
                'label' => 'Recusar',
            ],
        ],
        'messages' => [
            'accepted' => 'Pedido de mensagem aceite.',
            'dismissed' => 'Pedido de mensagem recusado.',
            'accept_required' => 'Aceita este pedido antes de enviares mensagens.',
            'unavailable' => 'De momento, não podes enviar um pedido de mensagem a esta pessoa.',
            'pending_limit' => 'Limite de mensagens antes de o pedido ser aceite: :limit. Mensagens restantes: :remaining.',
            'some_not_sent' => 'Destinatários não contactados: :count. De momento, não é possível enviar-lhes um pedido de mensagem.',
        ],
    ],

    'info' => [
        'heading' => [
            'label' => 'Informações da conversa',
        ],
        'actions' => [
            'message' => ['label' => 'Mensagem'],
            'search' => ['label' => 'Pesquisar'],
            'more' => ['label' => 'Mais'],
            'delete_chat' => [
                'label' => 'Eliminar conversa',
                'confirmation_message' => 'Queres eliminar esta conversa? Só será eliminada para ti. Os outros participantes continuarão a vê-la.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Só são permitidas conversas privadas e conversas contigo próprio.',
        ],
    ],

    'group' => [
        'verified' => 'Grupo verificado',
        'announcement' => 'Anúncio',
        'invite_message' => [
            'labels' => [
                'type' => 'Convite para conversa de grupo',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Ver grupo',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Informações do grupo',
            ],
            'labels' => [
                'members' => 'Membros',
                'add_description' => 'Adicionar uma descrição do grupo',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Nome do grupo',
                    'placeholder' => 'Introduz um nome',
                ],
                'description' => [
                    'label' => 'Descrição',
                    'placeholder' => 'Opcional',
                ],
                'photo' => [
                    'label' => 'Fotografia',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Queres eliminar a fotografia?',
                ],
                'delete_group' => [
                    'label' => 'Eliminar grupo',
                    'confirmation_message' => 'Queres eliminar este grupo?',
                    'helper_text' => 'Para eliminares o grupo, tens primeiro de remover todos os membros.',
                ],
                'add_members' => [
                    'label' => 'Adicionar membros',
                ],
                'group_permissions' => [
                    'label' => 'Permissões do grupo',
                ],
                'invite_via_link' => [
                    'label' => 'Convidar através da ligação do grupo',
                ],
                'exit_group' => [
                    'label' => 'Sair do grupo',
                    'confirmation_message' => 'Queres sair deste grupo?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Não tens permissão para editar este grupo.',
                'invalid_conversation_type_error' => 'Só são permitidas conversas de grupo.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Membros',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Pesquisar',
                    'placeholder' => 'Pesquisar membros',
                ],
            ],
            'labels' => [
                'members' => 'Membros',
                'owner' => 'Proprietário',
                'admin' => 'Administrador',
                'no_members_found' => 'Não foram encontrados membros',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Enviar mensagem a ti próprio',
                ],
                'send_message_to_member' => [
                    'label' => 'Enviar mensagem a :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Retirar permissões de administrador',
                    'confirmation_message' => 'Queres retirar as permissões de administrador a :member?',
                ],
                'make_admin' => [
                    'label' => 'Tornar administrador',
                    'confirmation_message' => 'Queres tornar :member administrador?',
                ],
                'remove_from_group' => [
                    'label' => 'Remover',
                    'confirmation_message' => 'Queres remover :member deste grupo?',
                ],
                'block_member' => [
                    'label' => 'Banir membro',
                    'confirmation_message' => 'Queres banir :member deste grupo?',
                ],
                'ban_member' => [
                    'label' => 'Banir membro',
                    'confirmation_message' => 'Queres banir :member deste grupo?',
                ],
                'past_members' => [
                    'label' => 'Antigos membros',
                ],
                'blocked_members' => [
                    'label' => 'Membros banidos',
                ],
                'banned_members' => [
                    'label' => 'Membros banidos',
                ],
                'load_more' => [
                    'label' => 'Carregar mais',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Só são permitidas conversas de grupo.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Adicionar membros',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Pesquisar',
                    'placeholder' => 'Pesquisar',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Guardar',
                ],
                'invite_via_link' => [
                    'label' => 'Convidar para o grupo através de uma ligação',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Só são permitidas conversas de grupo.',
                'members_limit_error' => 'Número máximo de membros: :count',
                'member_already_exists' => 'Já faz parte do grupo',
                'member_blocked' => 'Banido deste grupo',
                'group_add_privacy_denied' => 'As definições de privacidade de :member impedem que outras pessoas adicionem este utilizador a grupos.',
                'group_add_contacts_only' => 'Não podes adicionar :member porque ainda não tens uma conversa com esta pessoa.',
                'group_add_contacts_only_invite' => 'Não podes adicionar :member porque ainda não tens uma conversa com esta pessoa. Envia-lhe a ligação de convite para o grupo.',
                'contacts_only_hint' => 'Só podes adicionar pessoas com quem já conversas.',
                'contacts_only_hint_invite' => 'Só podes adicionar pessoas com quem já conversas. As restantes podem aderir através da ligação de convite.',
                'contacts_only_hint_after_create' => 'Só podes adicionar pessoas com quem já conversas. Cria o grupo e depois partilha a ligação de convite com as restantes.',
                'contacts_only_label' => 'Ainda não está nas tuas conversas',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Permissões',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Pesquisar',
                    'placeholder' => 'Pesquisar',
                ],
            ],
            'labels' => [
                'members_can' => 'Os membros podem',
                'admins_can' => 'Os administradores podem',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Editar informações do grupo',
                    'helper_text' => 'Inclui o nome, o ícone e a descrição.',
                ],
                'send_messages' => [
                    'label' => 'Enviar mensagens',
                ],
                'add_other_members' => [
                    'label' => 'Adicionar outros membros',
                ],
                'invite_others_via_link' => [
                    'label' => 'Convidar outras pessoas através de uma ligação',
                    'helper_text' => 'Permite aos membros copiar e enviar a ligação de convite principal do grupo.',
                ],
                'admin_approval' => [
                    'label' => 'Aprovar novos membros',
                    'helper_text' => 'Exige a aprovação dos administradores para quem aderir através de uma ligação de convite.',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Ligações de convite',
            ],
            'labels' => [
                'description' => 'Qualquer pessoa com conta pode abrir uma destas ligações e aderir ao grupo de acordo com as tuas definições de acesso.',
                'primary_link' => 'Ligação principal',
                'admin_approval_enabled' => 'Para aderir a este grupo é necessária a aprovação de um administrador.',
                'admin_approval_disabled' => 'Para aderir a este grupo não é necessária a aprovação de um administrador.',
                'primary_link_usage_empty' => 'Ainda ninguém aderiu',
                'primary_link_usage_limited' => 'Utilizações: :usages / :limit',
                'primary_link_usage_total' => 'Adesões até agora: :usages',
                'group_access' => 'Acesso ao grupo',
                'group_access_requires_approval' => 'Quem abrir estas ligações precisa da aprovação de um administrador para aderir ao grupo.',
                'group_access_open' => 'Quem abrir estas ligações pode aderir de imediato.',
                'join_requests' => 'Pedidos de adesão',
                'join_requests_helper' => 'Vê quem pediu para aderir a este grupo.',
                'additional_links' => 'Ligações adicionais',
                'additional_links_helper' => 'Cria ligações de convite adicionais, cada uma com o seu prazo de validade e limite de utilizações.',
                'additional_link_usage_limited' => 'Utilizações: :usages / :limit',
                'additional_link_usage_total' => 'Utilizações: :usages',
                'additional_link_expires' => 'Expira :time',
                'additional_link_never_expires' => 'Nunca expira',
                'additional_links_empty' => 'Ainda não há ligações adicionais. Cria uma para uma campanha limitada, um convite temporário ou para receber novos membros em privado.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Permissões do grupo',
                ],
                'send_via_chat' => [
                    'label' => 'Enviar ligação por mensagem',
                ],
                'copy_link' => [
                    'label' => 'Copiar ligação',
                ],
                'reset_link' => [
                    'label' => 'Repor ligação',
                ],
                'create_new_link' => [
                    'label' => 'Criar nova ligação',
                ],
                'load_more' => [
                    'label' => 'Carregar mais',
                ],
            ],
            'messages' => [
                'copied_success' => 'Ligação de convite copiada.',
                'copy_prompt' => 'Copia esta ligação',
                'reset_success' => 'A ligação de convite para o grupo foi reposta.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Nova ligação de convite',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Nome da ligação (opcional)',
                        'helper_text' => 'Só os administradores podem ver este nome.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Validade da ligação',
                    ],
                    'usage' => [
                        'label' => 'Limite de adesões',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 hora',
                        '1_day' => '1 dia',
                        '1_week' => '1 semana',
                        'never' => 'Nunca',
                    ],
                    'usage' => [
                        'unlimited' => 'Sem limite',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Continuam a aplicar-se as definições de acesso do grupo. Nos grupos públicos, a adesão é imediata. Nos grupos privados ou que exigem aprovação, é enviado um pedido de adesão.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Criar ligação',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Ligação de convite criada.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Ligação de convite',
                ],
                'labels' => [
                    'link' => 'Ligação',
                    'created_by' => 'Ligação criada por',
                    'unknown' => 'Desconhecido',
                    'uses' => 'Utilizações',
                    'limit' => 'Limite',
                    'unlimited' => 'Sem limite',
                    'expires' => 'Expira',
                    'never' => 'Nunca',
                    'keep_current' => 'Manter atual: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Editar ligação',
                    ],
                    'save' => [
                        'label' => 'Guardar alterações',
                    ],
                    'copy_link' => [
                        'label' => 'Copiar ligação',
                    ],
                    'share_link' => [
                        'label' => 'Partilhar ligação',
                    ],
                    'revoke' => [
                        'label' => 'Revogar ligação',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Ligação de convite atualizada.',
                    'limit_too_low' => 'Escolha um limite superior ao número de utilizações até agora (:count).',
                    'copied_success' => 'Ligação de convite copiada.',
                    'copy_prompt' => 'Copia esta ligação',
                    'revoke_confirmation' => 'Queres revogar esta ligação de convite?',
                    'revoked_success' => 'Ligação de convite revogada.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Enviar ligação de convite',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Pesquisar utilizadores',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Enviar',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Adere ao grupo :group através desta ligação de convite: :url',
                    'unavailable_left' => ':member saiu do grupo e tem de abrir pessoalmente a ligação de convite para voltar a aderir.',
                    'unavailable_removed' => ':member foi removido do grupo e não pode receber uma ligação de convite.',
                    'unavailable_blocked' => ':member está banido do grupo e não pode receber uma ligação de convite.',
                    'sent_success' => 'Ligação de convite enviada. Total de conversas: :count.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Recebeste um convite para um grupo',
                    'group_fallback' => 'Grupo',
                    'invite_title' => 'Convite para conversa de grupo',
                    'members_count' => 'Membros: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Cancelar',
                    ],
                    'continue' => [
                        'label' => 'Continuar',
                    ],
                    'join_group' => [
                        'label' => 'Aderir ao grupo',
                    ],
                    'request_to_join' => [
                        'label' => 'Pedir adesão',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Recebeste um convite para aderir a este grupo em :app.',
                    'join_directly' => 'Podes aderir já ao grupo através desta ligação de convite.',
                    'request_required' => 'Os administradores têm de aprovar a entrada de novos membros no grupo.',
                    'request_pending' => 'O teu pedido de adesão aguarda a aprovação dos administradores.',
                    'request_submitted' => 'O teu pedido de adesão foi enviado aos administradores do grupo.',
                    'join_blocked' => 'De momento, não podes aderir a este grupo com esta ligação de convite.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Pedidos de adesão',
                ],
                'labels' => [
                    'description' => 'Revê e gere os pedidos de adesão ao grupo recebidos através de uma ligação de convite.',
                    'review' => 'Rever',
                    'summary' => 'pedido de adesão|pedidos de adesão',
                    'unknown_user' => 'Utilizador desconhecido',
                    'requested_at' => 'Pedido enviado :time',
                    'via_invite_link' => 'através de uma ligação de convite',
                    'empty_state' => 'Não há pedidos de adesão pendentes.',
                    'count' => ':count pedido de adesão|:count pedidos de adesão',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Adicionar ao grupo',
                    ],
                    'approve_all' => [
                        'label' => 'Aceitar todos',
                        'confirmation_message' => 'Queres aceitar todos os pedidos de adesão pendentes?',
                    ],
                    'dismiss' => [
                        'label' => 'Recusar',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Fechar aviso de pedidos de adesão',
                    ],
                    'dismiss_all' => [
                        'label' => 'Recusar todos',
                        'confirmation_message' => 'Queres recusar todos os pedidos de adesão pendentes?',
                    ],
                    'load_more' => [
                        'label' => 'Carregar mais',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Pedidos não aprovados: :count. O grupo está cheio ou a ligação de convite já não está ativa.',
                    'invite_inactive' => 'A ligação de convite já não está ativa, pelo que não é possível aprovar o pedido.',
                    'approved_success' => 'Pedido de adesão aprovado.',
                    'approved_all_success' => ':count pedido de adesão aprovado.|:count pedidos de adesão aprovados.',
                    'dismissed_success' => 'Pedido de adesão recusado.',
                    'dismissed_all_success' => ':count pedido de adesão recusado.|:count pedidos de adesão recusados.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Aderir ao grupo',
                ],
                'labels' => [
                    'default_group_name' => 'Grupo',
                    'members_count' => ':count membro|:count membros',
                    'more_members' => 'Mais :count membro|Mais :count membros',
                    'already_member' => 'Já fazes parte deste grupo.',
                    'join_blocked' => 'De momento, não podes aderir a este grupo com este convite.',
                    'pending_review' => 'O teu pedido de adesão já aguarda a análise dos administradores.',
                    'requires_approval' => 'Os novos membros precisam da aprovação de um administrador para aderir ao grupo.',
                    'open_access' => 'Podes aderir já ao grupo.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Cancelar',
                    ],
                    'open_group' => [
                        'label' => 'Abrir grupo',
                    ],
                    'request_pending' => [
                        'label' => 'Pedido pendente',
                    ],
                    'request_to_join' => [
                        'label' => 'Pedir adesão',
                    ],
                    'join_group' => [
                        'label' => 'Aderir ao grupo',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Esta ligação de convite já não está ativa.',
                    'join_blocked' => 'De momento, não podes aderir a este grupo com este convite.',
                    'pending_request' => 'O teu pedido de adesão já está pendente.',
                    'request_sent' => 'O teu pedido de adesão foi enviado aos administradores.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Antigos membros',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Pesquisar antigos membros',
                ],
            ],
            'labels' => [
                'no_results' => 'Não foram encontrados antigos membros',
                'reason_left' => 'Saiu do grupo',
                'reason_removed' => 'Removido por um administrador',
                'reason_blocked' => 'Banido por um administrador',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Membros banidos',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Pesquisar membros banidos',
                ],
            ],
            'labels' => [
                'no_results' => 'Não foram encontrados membros banidos',
                'helper' => 'Os membros banidos só podem voltar a aderir quando o banimento for levantado.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Levantar banimento',
                    'confirmation_message' => 'Queres levantar o banimento de :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member já pode voltar a aderir ao grupo através de uma ligação de convite.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Membros banidos',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Pesquisar membros banidos',
                ],
            ],
            'labels' => [
                'no_results' => 'Não foram encontrados membros banidos',
                'helper' => 'Os membros banidos só podem voltar a aderir quando o banimento for levantado.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Levantar banimento',
                    'confirmation_message' => 'Queres levantar o banimento de :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member já pode voltar a aderir ao grupo através de uma ligação de convite.',
            ],
        ],
    ],

    'accessibility' => [
        'loading' => 'A carregar…',
        'unread_count' => 'Número de mensagens por ler',
        'unread_dot' => 'Há mensagens por ler',
        'disappearing' => 'Mensagens temporárias',
        'close' => 'Fechar',
        'back' => 'Voltar',
        'message' => 'Mensagem',
        'chat_options' => 'Opções da conversa',
        'more_options' => 'Mais opções',
        'new_chat' => 'Nova conversa',
        'home' => 'Início',
        'emoji' => 'Escolher emoji',
        'attach' => 'Anexar',
        'send' => 'Enviar',
        'send_like' => 'Enviar um «Gosto»',
        'remove_upload' => 'Remover :file',
        'cancel_reply' => 'Cancelar resposta',
        'play' => 'Reproduzir',
        'pause' => 'Pausar',
        'mute' => 'Silenciar',
        'download' => 'Transferir :file',
        'add_media' => 'Adicionar fotografias e vídeos',
        'add_files' => 'Adicionar ficheiros',
        'group_photo' => 'Fotografia do grupo',
        'delete_photo' => 'Eliminar fotografia',
        'edit_group_name' => 'Editar nome do grupo',
        'save_group_name' => 'Guardar nome do grupo',
        'edit_description' => 'Editar descrição',
        'save_description' => 'Guardar descrição',
        'link_options' => 'Opções da ligação',
        'link_name' => 'Nome da ligação',
        'remove_member' => 'Remover :member',
        'member_actions' => 'Ações para :member',
        'search_conversations' => 'Pesquisar conversas',
    ],

    'recording' => [
        'delete_question' => 'Eliminar esta gravação?',
        'keep' => 'Manter',
        'voice_message' => 'Mensagem de voz',
        'video_message' => 'Mensagem de vídeo',
        'record_voice' => 'Gravar uma mensagem de voz',
        'record_video' => 'Gravar uma mensagem de vídeo',
        'recorder' => 'Gravador',
        'starting' => 'Permita o acesso para continuar…',
        'recording' => 'A gravar',
        'paused' => 'Em pausa',
        'sending' => 'A enviar…',
        'start' => 'Iniciar gravação',
        'pause' => 'Pausar',
        'resume' => 'Retomar',
        'stop' => 'Parar',
        'retake' => 'Gravar novamente',
        'delete' => 'Eliminar',
        'send' => 'Enviar',
        'preview' => 'Ouça ou veja antes de enviar',
        'live_preview' => 'Pré-visualização da câmara',
        'camera_label' => 'Câmara',
        'microphone_label' => 'Microfone',
        'camera' => 'Câmara :number',
        'microphone' => 'Microfone :number',
        'seek' => 'Procurar posição',
        'fullscreen' => 'Ecrã inteiro',
        'audio_unsupported' => 'O seu navegador não consegue reproduzir este áudio.',
        'denied' => 'O acesso à câmara ou ao microfone foi recusado. Permita-o nas definições do navegador.',
        'no_device' => 'Não há câmara nem microfone disponíveis.',
        'unsupported' => 'O seu navegador não permite gravar.',
        'insecure' => 'A gravação requer uma ligação segura (HTTPS).',
        'failed' => 'Não foi possível enviar a gravação. Tente novamente.',
        'too_large' => 'O vídeo tem mais de :size MB.',
        'too_long' => 'O vídeo tem mais de :seconds segundos.',
        'unavailable' => 'Este servidor não pode receber mensagens de voz ou vídeo.',
    ],

    'drop' => [
        'here' => 'Largue aqui os ficheiros para os anexar',
        'busy' => 'Aguarde o fim do carregamento atual.',
        'unavailable' => 'Não pode anexar ficheiros aqui.',
    ],
    'important' => [
        'mark' => 'Marcar como importante',
        'unmark' => 'Remover marca',
        'badge' => 'Importante',
        'title' => 'Mensagens importantes',
        'empty' => 'As mensagens que marcar como importantes aparecem aqui. Só você as vê.',
        'more' => 'Mostrar mais',
    ],

    'pins' => [
        'title' => 'Mensagem fixada',
        'pin' => 'Fixar',
        'unpin' => 'Desafixar',
        'all' => 'Mensagens fixadas',
        'close' => 'Fechar',
        'unpin_all' => 'Desafixar tudo',
        'heading' => 'Fixar esta mensagem?',
        'also_for' => 'Fixar também para :name',
        'cancel' => 'Cancelar',
        'you_pinned' => 'Fixou uma mensagem',
        'pinned_by' => ':name fixou uma mensagem',
        'line' => 'Fixou uma mensagem',
    ],

    'reactions' => [
        'more' => 'Mais reações',
        'title' => 'Reações',
        'quick' => 'Reação com toque duplo',
        'change' => 'Alterar',
        'choose' => 'Escolha a sua reação com toque duplo',
        'off' => 'Desativada',
        'close' => 'Fechar',
    ],

    'read_info' => [
        'today' => 'Lida: hoje às :time',
        'yesterday' => 'Lida: ontem às :time',
        'on' => 'Lida: :date às :time',
        'read' => 'Lida',
        'seen_by' => 'Vista por: :count',
    ],

    'search' => [
        'title' => 'Pesquisar mensagens',
        'placeholder' => 'Pesquisar',
        'close' => 'Fechar',
        'older' => 'Resultado mais antigo',
        'newer' => 'Resultado mais recente',
        'counter' => ':current de :total',
        'none' => 'Nada encontrado',
        'from' => 'De',
        'members' => 'Pesquisar membros',
        'anyone' => 'Todos',
        'calendar' => 'Ir para a data',
        'previous_month' => 'Mês anterior',
        'next_month' => 'Mês seguinte',
        'list' => 'Mostrar em lista',
        'more' => 'Carregar mais',
        'all' => 'Tudo',
        'media' => 'Multimédia',
        'files' => 'Ficheiros',
        'links' => 'Ligações',
        'music' => 'Música',
        'voice' => 'Voz',
        'shared' => 'Multimédia partilhada',
        'date' => 'Data',
        'show_in_chat' => 'Mostrar na conversa',
        'download' => 'Transferir',
        'file_name' => 'Pesquisar por nome de ficheiro',
        'hint' => 'Escreva para pesquisar nas mensagens',
    ],

    'calendar' => [
        'choose_month' => 'Escolher mês e ano',
        'previous_year' => 'Ano anterior',
        'next_year' => 'Ano seguinte',
        'clear' => 'Limpar data',
    ],

    'chat_menu' => [
        'no_reply' => 'Não precisa responder',
        'open' => 'Abrir',
        'read' => 'Marcar como lida',
        'unread' => 'Marcar como não lida',
        'info' => 'Informações',
        'cancel' => 'Cancelar',
    ],

    'mute' => [
        'mute' => 'Silenciar notificações',
        'unmute' => 'Ativar notificações',
        'muted' => 'Silenciada',
        'mentions' => 'As menções a você continuam a notificar.',
        'hour' => 'Por 1 hora',
        'hours' => 'Por 8 horas',
        'week' => 'Por 1 semana',
        'forever' => 'Até eu ativar',
    ],

    'history' => [
        'unread' => 'Mensagens não lidas',
        'first_unread' => 'Primeira mensagem não lida',
        'latest' => 'Ir para as mensagens mais recentes',
        'latest_new' => 'Ir para as mensagens mais recentes (novas: :count)',
    ],

    'reorder' => [
        'earlier' => 'Mover :file para antes',
        'later' => 'Mover :file para depois',
        'moved' => ':file movido para a posição :position de :total',
    ],

    'next_unread' => [
        'pull' => 'Puxe para cima para a próxima conversa não lida',
        'release' => 'Solte para abrir a próxima conversa',
        'none' => 'Não há mais conversas não lidas',
    ],

    'mentions' => [
        'label' => 'Mencionar um membro',
    ],
];
