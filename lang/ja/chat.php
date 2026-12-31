<?php

return [

    'labels' => [
        'tampered' => 'このメッセージは表示できません。セキュリティ確認に失敗しました。',
        'self_read_only' => '保存したメッセージは保管用です。残したいメッセージをここに転送してください。',
        'writing_unavailable' => 'この表示ではまだ入力できません。',
        'only_admins_can_send' => 'メッセージを送信できるのは管理者のみです',
        'video_unsupported' => 'お使いのブラウザはHTML5動画に対応していません',
        'validation_error' => '入力エラー：:error',
        'upload_failed' => 'ファイルをアップロードできませんでした。',
        'this_app' => 'このアプリ',
        'edited' => '編集済み',
        'message_actions' => 'メッセージの操作',
        'you_replied_to_yourself' => '自分のメッセージに返信しました',
        'participant_replied_to_you' => ':senderさんがあなたに返信しました',
        'participant_replied_to_themself' => ':senderさんが自分のメッセージに返信しました',
        'participant_replied_other_participant' => ':senderから:receiverさんへの返信',
        'you' => '自分',
        'user' => 'ユーザー',
        'replying_to' => ':participantさんに返信中',
        'replying_to_yourself' => '自分のメッセージに返信中',
        'attachment' => '添付ファイル',
    ],

    'inputs' => [
        'message' => [
            'label' => 'メッセージ',
            'placeholder' => 'メッセージを入力',
        ],
        'media' => [
            'label' => 'メディア',
            'placeholder' => 'メディア',
        ],
        'files' => [
            'label' => 'ファイル',
            'placeholder' => 'ファイル',
        ],
    ],

    'message_groups' => [
        'today' => '今日',
        'yesterday' => '昨日',
    ],

    'date_formats' => [
        'date' => 'Y年n月j日',
        'date_time' => 'Y年n月j日 H:i',
    ],

    'emoji_picker' => [
        'categoriesLabel' => 'カテゴリー',
        'emojiUnsupportedMessage' => 'お使いのブラウザはカラー絵文字に対応していません。',
        'favoritesLabel' => 'お気に入り',
        'loadingMessage' => '読み込み中…',
        'networkErrorMessage' => '絵文字を読み込めませんでした。',
        'regionLabel' => '絵文字を選択',
        'searchDescription' => '検索結果が表示されたら、上下の矢印キーで選び、Enterキーで確定します。',
        'searchLabel' => '検索',
        'searchResultsLabel' => '検索結果',
        'skinToneDescription' => '一覧を開いたら、上下の矢印キーで選び、Enterキーで確定します。',
        'skinToneLabel' => '肌の色を選択（現在は{skinTone}）',
        'skinTonesLabel' => '肌の色',
        'skinTones' => [
            'デフォルト',
            '明るい肌色',
            'やや明るい肌色',
            '中間の肌色',
            'やや濃い肌色',
            '濃い肌色',
        ],
        'categories' => [
            'custom' => 'カスタム',
            'smileys-emotion' => '顔と表情',
            'people-body' => '人と体',
            'animals-nature' => '動物と自然',
            'food-drink' => '食べ物と飲み物',
            'travel-places' => '旅行と場所',
            'activities' => 'アクティビティ',
            'objects' => 'モノ',
            'symbols' => '記号',
            'flags' => '旗',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'コピー',
            'success_message' => 'メッセージをコピーしました',
            'prompt' => 'メッセージをコピー',
        ],
        'download_attachment' => [
            'label' => 'ダウンロード',
        ],
        'edit_message' => [
            'label' => '編集',
            'heading' => 'メッセージを編集',
            'save' => '保存',
            'cancel' => 'キャンセル',
        ],
        'react' => [
            'label' => ':emojiでリアクション',
        ],
        'open_group_info' => [
            'label' => 'グループ情報',
        ],
        'open_chat_info' => [
            'label' => 'チャット情報',
        ],
        'close_chat' => [
            'label' => 'チャットを閉じる',
        ],
        'clear_chat' => [
            'label' => 'チャット履歴を消去',
            'confirmation_message' => 'チャット履歴を消去しますか？自分の履歴だけが消去され、他の参加者の履歴には影響しません。',
        ],
        'delete_chat' => [
            'label' => 'チャットを削除',
            'confirmation_message' => 'このチャットを削除しますか？自分のチャット一覧からのみ削除され、他の参加者のチャットは残ります。',
        ],
        'delete_for_everyone' => [
            'label' => '全員の画面から削除',
            'confirmation_message' => 'よろしいですか？',
        ],
        'delete_for_me' => [
            'label' => '自分の画面から削除',
            'confirmation_message' => 'よろしいですか？',
        ],
        'delete_message' => [
            'label' => '削除',
            'heading' => 'メッセージを削除しますか？',
            'heading_many' => '選択したメッセージを削除しますか？',
            'also_for' => ':name さんの画面からも削除',
            'cancel' => 'キャンセル',
            'confirm' => '削除',
            'deleted_quote' => '削除されたメッセージ',
        ],
        'forward' => [
            'label' => '転送',
            'select' => '選択',
            'from' => '転送元:',
            'heading' => 'メッセージを転送 (:count)',
            'search' => 'チャットや人を検索',
            'saved' => '保存済みメッセージ',
            'hide_name' => '送信者名を隠す',
            'hide_captions' => 'キャプションを隠す',
            'comment' => 'コメントを追加',
            'send' => '送信',
            'sent' => '転送しました。チャット数: :count',
            'file_failed' => '転送できませんでした。このサーバーはファイルの1つを処理できませんでした。',
            'cancel' => 'キャンセル',
            'selected' => '選択中:',
        ],
        'quote' => [
            'label' => '引用',
            'heading' => '引用する部分を選択',
            'confirm' => '選択部分を引用',
            'cancel' => 'キャンセル',
            'jump' => '引用元のメッセージを表示',
        ],
        'reply' => [
            'label' => '返信',
        ],
        'exit_group' => [
            'label' => 'グループを退出',
            'confirmation_message' => 'このグループを退出しますか？',
        ],
        'upload_file' => [
            'label' => 'ファイル',
        ],
        'upload_media' => [
            'label' => '写真と動画',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => '自分用のチャットや個別チャットからは退出できません。',
        'owner_cannot_exit_conversation' => 'オーナーはチャットから退出できません。',
        'rate_limit' => '試行回数が多すぎます。しばらくしてからもう一度お試しください。',
        'conversation_not_found' => 'チャットが見つかりません。',
        'conversation_id_required' => 'チャットIDが必要です。',
        'invalid_conversation_input' => 'チャットの指定が正しくありません。',
        'replies_unavailable' => 'このチャットではメッセージを送信できません。',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'リクエストを承認するまで添付ファイルは表示されません。',
            'heading' => 'メッセージリクエスト',
            'description' => '返信するには、チャットを開いてリクエストを承認してください。',
            'outgoing_notice' => 'このメッセージリクエストは承認待ちです。相手は参加する前にこれまでのやり取りを確認できます。',
        ],
        'actions' => [
            'accept' => [
                'label' => '承認',
            ],
            'dismiss' => [
                'label' => '拒否',
            ],
        ],
        'messages' => [
            'accepted' => 'メッセージリクエストを承認しました。',
            'dismissed' => 'メッセージリクエストを拒否しました。',
            'accept_required' => '送信するには、まずこのメッセージリクエストを承認してください。',
            'unavailable' => '現在、このユーザーにはメッセージリクエストを送信できません。',
            'pending_limit' => '承認前に送れるメッセージは:limit件までです。あと:remaining件送信できます。',
            'some_not_sent' => '現在メッセージリクエストを送れない相手がいるため、:count人に届きませんでした。',
        ],
    ],

    'info' => [
        'heading' => [
            'label' => 'チャット情報',
        ],
        'actions' => [
            'message' => ['label' => 'メッセージ'],
            'search' => ['label' => '検索'],
            'more' => ['label' => 'その他'],
            'delete_chat' => [
                'label' => 'チャットを削除',
                'confirmation_message' => 'このチャットを削除しますか？自分のチャット一覧からのみ削除され、他の参加者のチャットは残ります。',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => '個別チャットと自分用のチャットでのみ利用できます。',
        ],
    ],

    'group' => [
        'verified' => '認証済みグループ',
        'announcement' => 'お知らせ',
        'invite_message' => [
            'labels' => [
                'type' => 'グループチャットへの招待',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'グループを表示',
                ],
            ],
        ],

        'info' => [
            'heading' => [
                'label' => 'グループ情報',
            ],
            'labels' => [
                'members' => 'メンバー',
                'add_description' => 'グループの説明を追加',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'グループ名',
                    'placeholder' => '名前を入力',
                ],
                'description' => [
                    'label' => '説明',
                    'placeholder' => '任意',
                ],
                'photo' => [
                    'label' => '写真',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'この写真を削除しますか？',
                ],
                'delete_group' => [
                    'label' => 'グループを削除',
                    'confirmation_message' => 'このグループを削除しますか？',
                    'helper_text' => 'グループを削除するには、先にすべてのメンバーを外してください。',
                ],
                'add_members' => [
                    'label' => 'メンバーを追加',
                ],
                'group_permissions' => [
                    'label' => 'グループの権限',
                ],
                'invite_via_link' => [
                    'label' => 'グループリンクで招待',
                ],
                'exit_group' => [
                    'label' => 'グループを退出',
                    'confirmation_message' => 'このグループを退出しますか？',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'このグループを編集する権限がありません。',
                'invalid_conversation_type_error' => 'グループチャットでのみ利用できます。',
            ],
        ],

        'members' => [
            'heading' => [
                'label' => 'メンバー',
            ],
            'inputs' => [
                'search' => [
                    'label' => '検索',
                    'placeholder' => 'メンバーを検索',
                ],
            ],
            'labels' => [
                'members' => 'メンバー',
                'owner' => 'オーナー',
                'admin' => '管理者',
                'no_members_found' => 'メンバーが見つかりません',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => '自分にメッセージを送信',
                ],
                'send_message_to_member' => [
                    'label' => ':memberさんにメッセージを送信',
                ],
                'dismiss_admin' => [
                    'label' => '管理者から外す',
                    'confirmation_message' => ':memberさんを管理者から外しますか？',
                ],
                'make_admin' => [
                    'label' => '管理者にする',
                    'confirmation_message' => ':memberさんを管理者にしますか？',
                ],
                'remove_from_group' => [
                    'label' => 'グループから外す',
                    'confirmation_message' => ':memberさんをこのグループから外しますか？',
                ],
                'block_member' => [
                    'label' => 'メンバーの参加を禁止',
                    'confirmation_message' => ':memberさんをグループから外し、再参加を禁止しますか？',
                ],
                'ban_member' => [
                    'label' => 'メンバーの参加を禁止',
                    'confirmation_message' => ':memberさんをグループから外し、再参加を禁止しますか？',
                ],
                'past_members' => [
                    'label' => '過去のメンバー',
                ],
                'blocked_members' => [
                    'label' => '参加禁止のメンバー',
                ],
                'banned_members' => [
                    'label' => '参加禁止のメンバー',
                ],
                'load_more' => [
                    'label' => 'さらに読み込む',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'グループチャットでのみ利用できます。',
            ],
        ],

        'add_members' => [
            'heading' => [
                'label' => 'メンバーを追加',
            ],
            'inputs' => [
                'search' => [
                    'label' => '検索',
                    'placeholder' => '検索',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => '保存',
                ],
                'invite_via_link' => [
                    'label' => 'リンクでグループに招待',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'グループチャットでのみ利用できます。',
                'members_limit_error' => 'グループのメンバーは:count人までです。',
                'member_already_exists' => 'すでにグループに追加されています',
                'member_blocked' => 'このグループへの参加は禁止されています',
                'group_add_privacy_denied' => ':memberさんは他の人からグループに追加されることを許可していません。',
                'group_add_contacts_only' => ':memberさんとはまだチャットしていないため、追加できません。',
                'group_add_contacts_only_invite' => ':memberさんとはまだチャットしていないため、追加できません。グループの招待リンクを送信してください。',
                'contacts_only_hint' => '追加できるのはチャットしたことのある相手のみです。',
                'contacts_only_hint_invite' => '追加できるのはチャットしたことのある相手のみです。他の人は招待リンクから参加できます。',
                'contacts_only_hint_after_create' => '追加できるのはチャットしたことのある相手のみです。他の人にはグループの作成後に招待リンクを共有してください。',
                'contacts_only_label' => 'まだチャットしていません',
            ],
        ],

        'permissions' => [
            'heading' => [
                'label' => '権限',
            ],
            'inputs' => [
                'search' => [
                    'label' => '検索',
                    'placeholder' => '検索',
                ],
            ],
            'labels' => [
                'members_can' => 'メンバーができること',
                'admins_can' => '管理者ができること',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'グループ情報を編集',
                    'helper_text' => 'グループ名、アイコン、説明を含みます',
                ],
                'send_messages' => [
                    'label' => 'メッセージを送信',
                ],
                'add_other_members' => [
                    'label' => '他のメンバーを追加',
                ],
                'invite_others_via_link' => [
                    'label' => 'リンクで他の人を招待',
                    'helper_text' => 'メンバーがグループのメイン招待リンクをコピーして送信できるようにします',
                ],
                'admin_approval' => [
                    'label' => '新規メンバーを承認',
                    'helper_text' => '招待リンクから参加するには管理者の承認が必要になります',
                ],
            ],
            'messages' => [],
        ],

        'invite_link' => [
            'heading' => [
                'label' => '招待リンク',
            ],
            'labels' => [
                'description' => 'アカウントをお持ちの方は誰でもリンクを開き、グループの参加設定に従って参加できます。',
                'primary_link' => 'メインリンク',
                'admin_approval_enabled' => 'このグループへの参加には管理者の承認が必要です。',
                'admin_approval_disabled' => 'このグループへの参加に管理者の承認は必要ありません。',
                'primary_link_usage_empty' => 'まだ参加者はいません',
                'primary_link_usage_limited' => '使用回数 :usages / :limit',
                'primary_link_usage_total' => 'これまでに:usages人が参加',
                'group_access' => 'グループへの参加設定',
                'group_access_requires_approval' => 'これらのリンクから参加するには管理者の承認が必要です。',
                'group_access_open' => 'これらのリンクを開くとすぐに参加できます。',
                'join_requests' => '参加リクエスト',
                'join_requests_helper' => 'このグループへの参加をリクエストした人を確認できます。',
                'additional_links' => '追加リンク',
                'additional_links_helper' => '有効期限や使用回数の上限を個別に設定した招待リンクを追加できます。',
                'additional_link_usage_limited' => '使用回数 :usages / :limit',
                'additional_link_usage_total' => ':usages回使用',
                'additional_link_expires' => ':timeに失効',
                'additional_link_never_expires' => '有効期限なし',
                'additional_links_empty' => '追加リンクはまだありません。期間限定のキャンペーンや一時的な招待、特定の人だけを招くときに作成できます。',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'グループの権限',
                ],
                'send_via_chat' => [
                    'label' => 'チャットでリンクを送信',
                ],
                'copy_link' => [
                    'label' => 'リンクをコピー',
                ],
                'reset_link' => [
                    'label' => 'リンクをリセット',
                ],
                'create_new_link' => [
                    'label' => '新しいリンクを作成',
                ],
                'load_more' => [
                    'label' => 'さらに読み込む',
                ],
            ],
            'messages' => [
                'copied_success' => '招待リンクをコピーしました。',
                'copy_prompt' => 'このリンクをコピー',
                'reset_success' => 'グループの招待リンクをリセットしました。',
            ],
            'create' => [
                'heading' => [
                    'label' => '新しい招待リンク',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'リンク名（任意）',
                        'helper_text' => 'この名前は管理者にのみ表示されます。',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'リンクの有効期間',
                    ],
                    'usage' => [
                        'label' => '参加人数の上限',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1時間',
                        '1_day' => '1日',
                        '1_week' => '1週間',
                        'never' => '無期限',
                    ],
                    'usage' => [
                        'unlimited' => '無制限',
                    ],
                ],
                'labels' => [
                    'approval_notice' => '承認の要否はグループの設定に従います。公開グループにはすぐに参加できます。非公開または承認制のグループには参加リクエストが送信されます。',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'リンクを作成',
                    ],
                ],
                'messages' => [
                    'created_success' => '招待リンクを作成しました。',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => '招待リンク',
                ],
                'labels' => [
                    'link' => 'リンク',
                    'created_by' => 'リンクの作成者',
                    'unknown' => '不明',
                    'uses' => '使用回数',
                    'limit' => '上限',
                    'unlimited' => '無制限',
                    'expires' => '有効期限',
                    'never' => '無期限',
                    'keep_current' => '現在のまま: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'リンクを編集',
                    ],
                    'save' => [
                        'label' => '変更を保存',
                    ],
                    'copy_link' => [
                        'label' => 'リンクをコピー',
                    ],
                    'share_link' => [
                        'label' => 'リンクを共有',
                    ],
                    'revoke' => [
                        'label' => 'リンクを無効にする',
                    ],
                ],
                'messages' => [
                    'updated_success' => '招待リンクを更新しました。',
                    'limit_too_low' => 'これまでの使用回数（:count）より大きい上限を選んでください。',
                    'copied_success' => '招待リンクをコピーしました。',
                    'copy_prompt' => 'このリンクをコピー',
                    'revoke_confirmation' => 'この招待リンクを無効にしますか？',
                    'revoked_success' => '招待リンクを無効にしました。',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => '招待リンクを送信',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'ユーザーを検索',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => '送信',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'この招待リンクから「:group」に参加してください。 :url',
                    'unavailable_left' => ':memberさんはこのグループを退出したため、再参加するには本人が招待リンクを開く必要があります。',
                    'unavailable_removed' => ':memberさんはこのグループから外されたため、招待リンクを受け取れません。',
                    'unavailable_blocked' => ':memberさんはこのグループへの参加を禁止されているため、招待リンクを受け取れません。',
                    'sent_success' => ':count件のチャットに招待リンクを送信しました。',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'グループに招待されました',
                    'group_fallback' => 'グループ',
                    'invite_title' => 'グループチャットへの招待',
                    'members_count' => 'メンバー:count人',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'キャンセル',
                    ],
                    'continue' => [
                        'label' => '続ける',
                    ],
                    'join_group' => [
                        'label' => 'グループに参加',
                    ],
                    'request_to_join' => [
                        'label' => '参加をリクエスト',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => ':appでこのグループに招待されました。',
                    'join_directly' => 'この招待リンクからすぐにグループに参加できます。',
                    'request_required' => '新しいメンバーがこのグループに参加するには管理者の承認が必要です。',
                    'request_pending' => '参加リクエストは管理者の承認待ちです。',
                    'request_submitted' => 'グループの管理者に参加リクエストを送信しました。',
                    'join_blocked' => '現在、この招待リンクからグループに参加することはできません。',
                ],
            ],
        ],

        'join' => [
            'requests' => [
                'heading' => [
                    'label' => '参加リクエスト',
                ],
                'labels' => [
                    'description' => '招待リンクから届いた参加リクエストを確認し、承認または拒否できます。',
                    'review' => '確認',
                    'summary' => '件の参加リクエスト',
                    'unknown_user' => '不明なユーザー',
                    'requested_at' => ':timeにリクエスト',
                    'via_invite_link' => '招待リンク経由',
                    'empty_state' => '現在、保留中の参加リクエストはありません。',
                    'count' => '参加リクエスト:count件',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'グループに追加',
                    ],
                    'approve_all' => [
                        'label' => 'すべて承認',
                        'confirmation_message' => '保留中の参加リクエストをすべて承認しますか？',
                    ],
                    'dismiss' => [
                        'label' => '拒否',
                    ],
                    'dismiss_banner' => [
                        'label' => '参加リクエストのバナーを閉じる',
                    ],
                    'dismiss_all' => [
                        'label' => 'すべて拒否',
                        'confirmation_message' => '保留中の参加リクエストをすべて拒否しますか？',
                    ],
                    'load_more' => [
                        'label' => 'さらに読み込む',
                    ],
                ],
                'messages' => [
                    'not_approved' => ':count件のリクエストを承認できませんでした。グループが定員に達したか、招待リンクが無効になっています。',
                    'invite_inactive' => '招待リンクが無効になっているため、リクエストを承認できません。',
                    'approved_success' => '参加リクエストを承認しました。',
                    'approved_all_success' => '参加リクエストを:count件承認しました。',
                    'dismissed_success' => '参加リクエストを拒否しました。',
                    'dismissed_all_success' => '参加リクエストを:count件拒否しました。',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'グループに参加',
                ],
                'labels' => [
                    'default_group_name' => 'グループ',
                    'members_count' => 'メンバー:count人',
                    'more_members' => '他:count人',
                    'already_member' => 'すでにこのグループのメンバーです。',
                    'join_blocked' => '現在、この招待ではグループに参加できません。',
                    'pending_review' => '参加リクエストはすでに送信され、管理者の確認待ちです。',
                    'requires_approval' => '新しいメンバーがこのグループに参加するには管理者の承認が必要です。',
                    'open_access' => 'このグループにはすぐに参加できます。',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'キャンセル',
                    ],
                    'open_group' => [
                        'label' => 'グループを開く',
                    ],
                    'request_pending' => [
                        'label' => '承認待ち',
                    ],
                    'request_to_join' => [
                        'label' => '参加をリクエスト',
                    ],
                    'join_group' => [
                        'label' => 'グループに参加',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'この招待リンクは無効になっています。',
                    'join_blocked' => '現在、この招待ではグループに参加できません。',
                    'pending_request' => '参加リクエストはすでに送信され、承認待ちです。',
                    'request_sent' => '管理者に参加リクエストを送信しました。',
                ],
            ],
        ],

        'past_members' => [
            'heading' => [
                'label' => '過去のメンバー',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => '過去のメンバーを検索',
                ],
            ],
            'labels' => [
                'no_results' => '過去のメンバーが見つかりません',
                'reason_left' => 'グループを退出',
                'reason_removed' => '管理者がグループから除外',
                'reason_blocked' => '管理者が参加を禁止',
                'at' => ':time',
            ],
        ],

        'blocked_members' => [
            'heading' => [
                'label' => '参加禁止のメンバー',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => '参加禁止のメンバーを検索',
                ],
            ],
            'labels' => [
                'no_results' => '参加禁止のメンバーが見つかりません',
                'helper' => '参加禁止を解除するまで、対象のメンバーは再参加できません。',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => '参加禁止を解除',
                    'confirmation_message' => ':memberさんの参加禁止を解除しますか？',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':memberさんはグループの招待リンクから再参加できるようになりました。',
            ],
        ],

        'banned_members' => [
            'heading' => [
                'label' => '参加禁止のメンバー',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => '参加禁止のメンバーを検索',
                ],
            ],
            'labels' => [
                'no_results' => '参加禁止のメンバーが見つかりません',
                'helper' => '参加禁止を解除するまで、対象のメンバーは再参加できません。',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => '参加禁止を解除',
                    'confirmation_message' => ':memberさんの参加禁止を解除しますか？',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':memberさんはグループの招待リンクから再参加できるようになりました。',
            ],
        ],
    ],

    'accessibility' => [
        'loading' => '読み込み中…',
        'unread_count' => '未読メッセージ数',
        'unread_dot' => '未読マーク',
        'disappearing' => '消えるメッセージ',
        'close' => '閉じる',
        'back' => '戻る',
        'message' => 'メッセージ',
        'chat_options' => 'チャットのオプション',
        'more_options' => 'その他のオプション',
        'new_chat' => '新しいチャット',
        'home' => 'ホーム',
        'emoji' => '絵文字',
        'attach' => '添付',
        'send' => '送信',
        'send_like' => 'いいねを送信',
        'remove_upload' => ':fileを削除',
        'cancel_reply' => '返信をキャンセル',
        'play' => '再生',
        'pause' => '一時停止',
        'mute' => 'ミュート',
        'download' => ':fileをダウンロード',
        'add_media' => '写真と動画を追加',
        'add_files' => 'ファイルを追加',
        'group_photo' => 'グループ写真',
        'delete_photo' => '写真を削除',
        'edit_group_name' => 'グループ名を編集',
        'save_group_name' => 'グループ名を保存',
        'edit_description' => '説明を編集',
        'save_description' => '説明を保存',
        'link_options' => 'リンクのオプション',
        'link_name' => 'リンク名',
        'remove_member' => ':memberさんの選択を解除',
        'member_actions' => ':memberさんの操作メニュー',
        'search_conversations' => 'チャットを検索',
    ],

    'recording' => [
        'delete_question' => 'この録音・録画を削除しますか？',
        'keep' => '残す',
        'voice_message' => 'ボイスメッセージ',
        'video_message' => 'ビデオメッセージ',
        'record_voice' => 'ボイスメッセージを録音',
        'record_video' => 'ビデオメッセージを録画',
        'recorder' => 'レコーダー',
        'starting' => '続けるにはアクセスを許可してください…',
        'recording' => '録画・録音中',
        'paused' => '一時停止中',
        'sending' => '送信中…',
        'start' => '録画を開始',
        'pause' => '一時停止',
        'resume' => '再開',
        'stop' => '停止',
        'retake' => '撮り直す',
        'delete' => '削除',
        'send' => '送信',
        'preview' => '送信前に確認してください',
        'live_preview' => 'カメラのプレビュー',
        'camera_label' => 'カメラ',
        'microphone_label' => 'マイク',
        'camera' => 'カメラ :number',
        'microphone' => 'マイク :number',
        'seek' => 'シーク',
        'fullscreen' => '全画面表示',
        'audio_unsupported' => 'お使いのブラウザではこの音声を再生できません。',
        'denied' => 'カメラまたはマイクへのアクセスが拒否されました。ブラウザの設定で許可してください。',
        'no_device' => '使用できるカメラまたはマイクがありません。',
        'unsupported' => 'お使いのブラウザは録画・録音に対応していません。',
        'insecure' => '録画・録音には安全な接続（HTTPS）が必要です。',
        'failed' => '送信できませんでした。もう一度お試しください。',
        'too_large' => '動画が :size MB を超えています。',
        'too_long' => '動画が :seconds 秒を超えています。',
        'unavailable' => 'このサーバーはボイスメッセージとビデオメッセージを受け付けられません。',
    ],

    'drop' => [
        'here' => 'ここにファイルをドロップして添付',
        'busy' => '現在のアップロードが終わるまでお待ちください。',
        'unavailable' => 'ここにはファイルを添付できません。',
    ],
    'important' => [
        'mark' => '重要としてマーク',
        'unmark' => 'マークを外す',
        'badge' => '重要',
        'title' => '重要なメッセージ',
        'empty' => '重要としてマークしたメッセージがここに表示されます。表示されるのはあなただけです。',
        'more' => 'さらに表示',
    ],

    'pins' => [
        'title' => 'ピン留めメッセージ',
        'pin' => 'ピン留め',
        'unpin' => 'ピン留めを外す',
        'all' => 'ピン留めメッセージ一覧',
        'close' => '閉じる',
        'unpin_all' => 'すべて外す',
        'heading' => 'このメッセージをピン留めしますか？',
        'also_for' => ':name さんにもピン留めする',
        'cancel' => 'キャンセル',
        'you_pinned' => 'メッセージをピン留めしました',
        'pinned_by' => ':name さんがメッセージをピン留めしました',
        'line' => 'メッセージをピン留めしました',
    ],

    'reactions' => [
        'more' => 'その他のリアクション',
        'title' => 'リアクション',
        'quick' => 'ダブルタップのリアクション',
        'change' => '変更',
        'choose' => 'ダブルタップのリアクションを選択',
        'off' => 'オフ',
        'close' => '閉じる',
    ],

    'read_info' => [
        'today' => '既読: 今日 :time',
        'yesterday' => '既読: 昨日 :time',
        'on' => '既読: :date :time',
        'read' => '既読',
        'seen_by' => '閲覧: :count',
    ],

    'search' => [
        'title' => 'メッセージを検索',
        'placeholder' => '検索',
        'close' => '閉じる',
        'older' => '古い結果',
        'newer' => '新しい結果',
        'counter' => ':current / :total',
        'none' => '見つかりません',
        'from' => '送信者',
        'members' => 'メンバーを検索',
        'anyone' => '全員',
        'calendar' => '日付へ移動',
        'previous_month' => '前の月',
        'next_month' => '次の月',
        'list' => '一覧で表示',
        'more' => 'さらに読み込む',
        'all' => 'すべて',
        'media' => 'メディア',
        'files' => 'ファイル',
        'links' => 'リンク',
        'music' => '音楽',
        'voice' => 'ボイス',
        'shared' => '共有メディア',
        'date' => '日付',
        'show_in_chat' => 'チャットで表示',
        'download' => 'ダウンロード',
        'file_name' => 'ファイル名で検索',
        'hint' => '入力してメッセージを検索',
    ],

    'calendar' => [
        'choose_month' => '年と月を選択',
        'previous_year' => '前の年',
        'next_year' => '次の年',
        'clear' => '日付をクリア',
    ],

    'chat_menu' => [
        'no_reply' => '返信不要',
        'open' => '開く',
        'read' => '既読にする',
        'unread' => '未読にする',
        'info' => '情報',
        'cancel' => 'キャンセル',
    ],

    'mute' => [
        'mute' => '通知をミュート',
        'unmute' => 'ミュートを解除',
        'muted' => 'ミュート中',
        'mentions' => 'あなたへのメンションは引き続き通知されます。',
        'hour' => '1時間',
        'hours' => '8時間',
        'week' => '1週間',
        'forever' => '解除するまで',
    ],

    'history' => [
        'unread' => '未読メッセージ',
        'first_unread' => '最初の未読メッセージ',
        'latest' => '最新のメッセージへ移動',
        'latest_new' => '最新のメッセージへ移動（新着:count件）',
    ],

    'reorder' => [
        'earlier' => ':file を前へ移動',
        'later' => ':file を後ろへ移動',
        'moved' => ':file を :total 件中 :position 番目に移動しました',
    ],

    'next_unread' => [
        'pull' => '引き上げて次の未読チャットへ',
        'release' => '指を離すと次のチャットを開きます',
        'none' => 'ほかに未読のチャットはありません',
    ],

    'mentions' => [
        'label' => 'メンバーをメンション',
    ],
];
