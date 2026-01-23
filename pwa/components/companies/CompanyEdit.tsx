"use client";

import {
  Edit,
  SimpleForm,
  TextInput,
  BooleanInput,
  required,
  email,
  useRecordContext,
} from "react-admin";
import { Box, Typography, Avatar } from "@mui/material";

const CompanyTitle = () => {
  const record = useRecordContext();
  return record ? <span>Modifier {record.name}</span> : null;
};

export const CompanyEdit = () => (
  <Edit title={<CompanyTitle />}>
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
        />
      </Box>
    </SimpleForm>
  </Edit>
);
