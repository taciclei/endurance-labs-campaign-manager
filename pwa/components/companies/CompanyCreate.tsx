"use client";

import {
  Create,
  SimpleForm,
  TextInput,
  BooleanInput,
  required,
  email,
} from "react-admin";
import { Box, Typography } from "@mui/material";

export const CompanyCreate = () => (
  <Create title="Nouvelle entreprise">
    <SimpleForm>
      <Box sx={{ width: "100%", maxWidth: 600 }}>
        <Typography variant="h6" sx={{ mb: 2, fontWeight: 600 }}>
          Informations de l'entreprise
        </Typography>

        <TextInput
          source="name"
          label="Nom de l'entreprise"
          validate={required("Le nom est obligatoire")}
          fullWidth
        />

        <TextInput
          source="email"
          label="Email de contact"
          validate={email("Email invalide")}
          fullWidth
        />

        <TextInput
          source="phone"
          label="Téléphone"
          fullWidth
        />

        <TextInput
          source="address"
          label="Adresse"
          multiline
          rows={3}
          fullWidth
        />

        <BooleanInput
          source="active"
          label="Entreprise active"
          defaultValue={true}
        />
      </Box>
    </SimpleForm>
  </Create>
);
