{extends file='layout.tpl'}

{block name=content}
    <h1>{$title|escape}</h1>

    {if $categories|@count > 0}
        {foreach from=$categories item=category}
            <section class="section">
                <h2>{$category.name|escape}</h2>
                <p>{$category.description|default:''|escape}</p>

                {if $category.posts|@count > 0}
                    <div class="post-list">
                        {foreach from=$category.posts item=post}
                            <article class="post-card">
                                <h3>
                                    <a href="/post/{$post.id}">{$post.title|escape}</a>
                                </h3>
                                <p>{$post.description|default:''|escape}</p>
                                <small>Просмотры: {$post.views_count|default:0|escape}</small>
                            </article>
                        {/foreach}
                    </div>
                {/if}

                <p>
                    <a href="/category/{$category.id}">Все статьи</a>
                </p>
            </section>
        {/foreach}
    {else}
        <p>Пока нет категорий со статьями.</p>
    {/if}
{/block}
