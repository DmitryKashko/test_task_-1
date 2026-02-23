{extends file='layout.tpl'}

{block name=content}
    <h1>404</h1>
    <p>{$message|default:'Страница не найдена.'|escape}</p>
    <p><a href="/">Вернуться на главную</a></p>
{/block}
