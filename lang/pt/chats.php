<?php

return [
    'labels' => [
        'draft' => 'Rascunho',
        'heading' => 'Conversas',
        'no_conversations_yet' => 'Ainda não tens conversas. Inicia uma nova conversa quando quiseres.',
        'no_conversations_found' => 'Não foram encontradas conversas.',
        'you' => 'Tu',
        'attachment' => 'Anexo',
        'now' => 'Agora',
        'load_more' => 'Carregar mais',
    ],

    'inputs' => [
        'search' => [
            'label' => 'Pesquisar conversas',
            'placeholder' => 'Pesquisar',
        ],
    ],

    'requests' => [
        'heading' => 'Pedidos de mensagem',
        'actions' => [
            'open' => [
                'label' => 'Pedidos',
            ],
            'close' => [
                'label' => 'Fechar pedidos',
            ],
        ],
        'labels' => [
            'description' => 'Revê os pedidos recebidos e acompanha os que enviaste.',
            'incoming' => 'Recebidos',
            'outgoing' => 'Enviados',
            'pending' => 'Pendente',
            'no_message' => 'Ainda não há mensagens',
            'empty_state' => 'Não tens pedidos de mensagem ativos.',
            'incoming_empty_state' => 'Não tens pedidos de mensagem por responder.',
            'outgoing_empty_state' => 'Não tens pedidos enviados à espera de resposta.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Pesquisar nas configurações',
            'empty' => 'Nenhuma configuração encontrada',
            'clear' => 'Limpar pesquisa',
        ],
        'edit_profile' => 'Editar perfil',
        'appearance' => [
            'heading' => 'Aparência',
            'system' => 'Sistema',
            'light' => 'Claro',
            'dark' => 'Escuro',
        ],
        'heading' => 'Definições',
        'actions' => [
            'open' => [
                'label' => 'Definições',
            ],
            'close' => [
                'label' => 'Fechar definições',
            ],
            'back' => [
                'label' => 'Voltar',
            ],
        ],
        'labels' => [
            'profile' => 'Perfil',
        ],
        'general' => [
            'heading' => 'Geral',
            'profile' => [
                'description' => 'O teu perfil em :app.',
            ],
        ],
        'options' => [
            'chat_list' => [
                'label' => 'Lista de conversas',
                'description' => 'Conversas sem resposta, arquivo automático',
            ],
            'notifications' => [
                'label' => 'Notificações',
                'description' => 'Mensagens, grupos, pré-visualizações e som',
            ],
            'security_privacy' => [
                'label' => 'Segurança e privacidade',
                'description' => 'Grupos e confirmações de leitura',
            ],
        ],
        'chat_list' => [
            'heading' => 'Lista de conversas',
            'waiting' => [
                'label' => 'Voltar ao topo as conversas sem resposta',
                'description' => 'Uma conversa volta ao topo quando a última mensagem não é sua e você não responde há esse tempo. Grupos só quando você é mencionado, citado ou solicitado.',
                'off' => 'Desativado',
                '1h' => 'Após 1 hora',
                '4h' => 'Após 4 horas',
                '24h' => 'Após 24 horas',
                '3d' => 'Após 3 dias',
            ],
            'archive' => [
                'label' => 'Arquivar conversas inativas',
                'description' => 'Conversas sem mensagens novas vão para o arquivo. Ficam as não lidas ou sem resposta, os rascunhos e as com mensagens salvas.',
                'off' => 'Desativado',
                '7d' => 'Após 7 dias',
                '30d' => 'Após 30 dias',
                '3m' => 'Após 3 meses',
                '6m' => 'Após 6 meses',
            ],
        ],
        'notifications' => [
            'heading' => 'Notificações',
            'description' => 'Escolhe como queres que :app te avise de novas atividades.',
            'options' => [
                'enabled' => [
                    'label' => 'Permitir notificações',
                    'description' => 'Mostrar notificações de novas mensagens.',
                ],
                'messages' => [
                    'label' => 'Mensagens',
                    'description' => 'Avisar quando chegarem novas mensagens diretas.',
                ],
                'groups' => [
                    'label' => 'Grupos',
                    'description' => 'Avisar quando houver atividade nos grupos.',
                ],
                'sound' => [
                    'label' => 'Som',
                    'description' => 'Reproduzir um som e vibrar ao receber novas notificações.',
                ],
            ],
            'allow_browser' => 'Permitir notificações neste navegador',
            'blocked_browser' => 'As notificações estão bloqueadas. Permita-as para este site nas definições do navegador.',
            'install_to_notify' => 'Para receber notificações, adicione a aplicação ao ecrã principal e abra-a a partir daí.',
            'content' => [
                'label' => 'O que as notificações mostram',
                'description' => 'Vale também na tela bloqueada.',
                'name_text' => 'Nome e mensagem',
                'name' => 'Só o nome',
                'count' => 'Só o número de mensagens',
                'generic' => 'Só “Nova mensagem”',
                'hidden' => 'Ocultar na tela bloqueada',
                'hidden_hint' => 'O app Android não as mostra na tela bloqueada; o navegador do telefone não mostra nenhuma.',
                'new_messages' => 'Novas mensagens: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Nova mensagem',
                'private_body' => ':sender enviou-te uma mensagem',
                'group_body' => ':sender enviou uma mensagem',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Segurança e privacidade',
            'description' => 'Gere as definições de privacidade que controlam como os outros utilizadores podem interagir contigo.',
            'options' => [
                'groups' => [
                    'label' => 'Grupos',
                    'description' => 'Escolhe quem te pode adicionar a grupos.',
                ],
            ],
            'groups' => [
                'heading' => 'Grupos',
                'options' => [
                    'add_me' => [
                        'label' => 'Permitir que outras pessoas me adicionem a grupos',
                        'description' => 'Se desativares esta opção, ninguém te poderá encontrar ao pesquisar novos membros nem adicionar-te a grupos em :app.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Confirmações de leitura',
                'options' => [
                    'share' => [
                        'label' => 'Partilhar a hora da minha última leitura',
                        'description' => 'Se desativares esta opção, :app não enviará a outras pessoas a hora a que leste uma conversa pela última vez. A tua contagem de mensagens por ler não será afetada.',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => 'Indicador de escrita',
                'options' => [
                    'share' => [
                        'label' => 'Mostrar quando estou a escrever',
                        'description' => 'Quando está desativado, os outros não veem que está a escrever, a gravar ou a carregar ficheiros. Continua a ver quando eles o fazem.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'Novo grupo',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Precisa de resposta',
        'mark' => 'Pedir resposta',
        'unmark' => 'Remover marca de resposta',
        'owed' => 'Aguarda a sua resposta',
    ],

    'waiting' => [
        'marker' => 'Aguardando sua resposta',
    ],
];
