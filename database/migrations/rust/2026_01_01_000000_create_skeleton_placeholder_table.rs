use laravel::db::AnyTransaction;

pub async fn migrate(tx: &mut AnyTransaction<'_>) -> laravel::Result<()> {
    tx.schema()
        .create("skeleton_placeholder", |table| {
            table.id();
            table.timestamps();
        })
        .await
}
