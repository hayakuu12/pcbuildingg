USE pcbuilding;

ALTER TABLE commandes
    ADD COLUMN recu_virement VARCHAR(255) DEFAULT NULL;
