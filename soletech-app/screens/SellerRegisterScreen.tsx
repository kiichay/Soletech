"use client"

import { useState } from "react"
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  ScrollView,
  StyleSheet,
  Alert,
  ActivityIndicator,
  Image,
} from "react-native"
import { Ionicons } from "@expo/vector-icons"
import * as ImagePicker from "expo-image-picker"
import * as DocumentPicker from "expo-document-picker"

const SellerRegisterScreen = ({ navigation }: { navigation: any }) => {
  const [email, setEmail] = useState("")
  const [username, setUsername] = useState("")
  const [password, setPassword] = useState("")
  const [confirmPassword, setConfirmPassword] = useState("")
  const [firstname, setFirstname] = useState("")
  const [lastname, setLastname] = useState("")
  const [middle, setMiddle] = useState("")
  const [contact, setContact] = useState("")
  const [address, setAddress] = useState("")
  const [profileImage, setProfileImage] = useState<string | null>(null)
  const [legitimacyFile, setLegitimacyFile] = useState<any>(null)
  const [loading, setLoading] = useState(false)

  // --- 📸 Profile Image Picker ---
  const handleImageSelect = async () => {
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ImagePicker.MediaTypeOptions.Images,
      allowsEditing: true,
      aspect: [1, 1],
      quality: 0.8,
    })
    if (!result.canceled) {
      setProfileImage(result.assets[0].uri)
    }
  }

  // --- 📄 Legitimacy File Picker ---
  const handleFileSelect = async () => {
    const result = await DocumentPicker.getDocumentAsync({
      type: ["application/pdf", "image/*"],
      copyToCacheDirectory: true,
    })
    if (result.canceled) return
    setLegitimacyFile(result.assets[0])
  }

  // --- 📤 Registration Handler ---
  const handleRegister = async () => {
    if (!email || !username || !password || !confirmPassword || !firstname || !lastname || !contact || !profileImage || !address || !legitimacyFile) {
      Alert.alert("Error", "Please fill in all required fields")
      return
    }

    if (password !== confirmPassword) {
      Alert.alert("Error", "Passwords do not match")
      return
    }

    setLoading(true)

    try {
      const formData = new FormData()
      formData.append("email", email)
      formData.append("username", username)
      formData.append("password", password)
      formData.append("firstname", firstname)
      formData.append("lastname", lastname)
      formData.append("middleinitial", middle)
      formData.append("contactnumber", contact)
      formData.append("address", address)
      formData.append("role", "seller")

      // Attach image (if any)
      if (profileImage) {
        formData.append("photo", {
          uri: profileImage,
          name: "profile.jpg",
          type: "image/jpeg",
        } as any)
      }

      // Attach legitimacy file (if any)
      if (legitimacyFile) {
        formData.append("document", {
          uri: legitimacyFile.uri,
          name: legitimacyFile.name,
          type: legitimacyFile.mimeType || "application/octet-stream",
        } as any)
      }

      const response = await fetch("http://192.168.1.10:8000/API/seller_register.php", {
        method: "POST",
        body: formData,
        headers: {
          "Content-Type": "multipart/form-data",
        },
      })

      const data = await response.json()

      if (response.ok && data.status === "success") {
        Alert.alert("Success", "Registration successful! Please log in.")
        navigation.navigate("Login")
      } else {
        Alert.alert("Error", data.message || "Registration failed")
      }
    } catch (error) {
      Alert.alert("Error", "Failed to connect to the server.")
    } finally {
      setLoading(false)
    }
  }

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.contentContainer}>
      <TouchableOpacity style={styles.backButton} onPress={() => navigation.goBack()}>
        <Ionicons name="arrow-back" size={24} color="#4a2c2a" />
      </TouchableOpacity>

      <View style={styles.formContainer}>
        <Text style={styles.formTitle}>Seller Registration</Text>

        {/* 📸 Profile Image */}
        <TouchableOpacity style={styles.imagePicker} onPress={handleImageSelect}>
          {profileImage ? (
            <Image source={{ uri: profileImage }} style={styles.profileImage} />
          ) : (
            <View style={styles.imagePlaceholder}>
              <Ionicons name="camera" size={40} color="#4a2c2a" />
              <Text style={styles.imageText}>Upload Profile Photo</Text>
            </View>
          )}
        </TouchableOpacity>

        {/* 👇 Form Inputs */}
        <Text style={styles.label}>First Name:</Text>
        <TextInput style={styles.input} value={firstname} onChangeText={setFirstname} placeholder="Enter first name" />

        <Text style={styles.label}>Last Name:</Text>
        <TextInput style={styles.input} value={lastname} onChangeText={setLastname} placeholder="Enter last name" />

        <Text style={styles.label}>Middle Initial:</Text>
        <TextInput style={styles.input} value={middle} onChangeText={setMiddle} placeholder="M.I." />

        <Text style={styles.label}>Contact Number:</Text>
        <TextInput
          style={styles.input}
          value={contact}
          onChangeText={setContact}
          placeholder="09XXXXXXXXX"
          keyboardType="phone-pad"
        />

        <Text style={styles.label}>Address:</Text>
        <TextInput style={styles.input} value={address} onChangeText={setAddress} placeholder="Enter address" />

        <Text style={styles.label}>Email:</Text>
        <TextInput
          style={styles.input}
          value={email}
          onChangeText={setEmail}
          placeholder="your@email.com"
          keyboardType="email-address"
        />

        <Text style={styles.label}>Username:</Text>
        <TextInput style={styles.input} value={username} onChangeText={setUsername} placeholder="Username" />

        <Text style={styles.label}>Password:</Text>
        <TextInput
          style={styles.input}
          value={password}
          onChangeText={setPassword}
          placeholder="••••••"
          secureTextEntry
        />

        <Text style={styles.label}>Confirm Password:</Text>
        <TextInput
          style={styles.input}
          value={confirmPassword}
          onChangeText={setConfirmPassword}
          placeholder="••••••"
          secureTextEntry
        />

        {/* 📄 Legitimacy File Upload */}
        <TouchableOpacity style={styles.fileButton} onPress={handleFileSelect}>
          <Ionicons name="document-attach" size={22} color="#4a2c2a" />
          <Text style={styles.fileButtonText}>
            {legitimacyFile ? legitimacyFile.name : "Upload Legitimacy Document"}
          </Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={[styles.registerButton, loading && styles.registerButtonDisabled]}
          onPress={handleRegister}
          disabled={loading}
        >
          {loading ? <ActivityIndicator color="white" /> : <Text style={styles.registerButtonText}>Register</Text>}
        </TouchableOpacity>

        <TouchableOpacity onPress={() => navigation.navigate("Login")}>
          <Text style={styles.loginLink}>Already have an account? Login</Text>
        </TouchableOpacity>
      </View>
    </ScrollView>
  )
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: "#c4a079" },
  contentContainer: { padding: 20 },
  backButton: { marginBottom: 20 },
  formContainer: {
    backgroundColor: "#f1c493ff",
    borderRadius: 25,
    padding: 30,
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.2,
    shadowRadius: 32,
    elevation: 5,
  },
  formTitle: { fontSize: 28, fontWeight: "700", color: "white", textAlign: "center", marginBottom: 25 },
  label: { fontSize: 14, fontWeight: "500", color: "#4a2c2a", marginBottom: 8 },
  input: {
    backgroundColor: "#fff",
    borderRadius: 12,
    padding: 14,
    marginBottom: 20,
    fontSize: 16,
    color: "#4a2c2a",
  },
  imagePicker: { alignItems: "center", marginBottom: 25 },
  imagePlaceholder: {
    width: 120,
    height: 120,
    borderRadius: 60,
    borderWidth: 2,
    borderColor: "#4a2c2a",
    justifyContent: "center",
    alignItems: "center",
    backgroundColor: "#fff",
  },
  imageText: { fontSize: 10, color: "#4a2c2a", marginTop: 5, fontWeight: "500" },
  profileImage: { width: 120, height: 120, borderRadius: 60, borderWidth: 2, borderColor: "#4a2c2a" },
  fileButton: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "#fff",
    borderRadius: 12,
    padding: 14,
    marginBottom: 20,
    borderWidth: 1,
    borderColor: "#4a2c2a",
  },
  fileButtonText: { color: "#4a2c2a", fontWeight: "600", marginLeft: 8 },
  registerButton: {
    backgroundColor: "#e19a52",
    borderRadius: 12,
    padding: 16,
    alignItems: "center",
    marginBottom: 15,
    borderWidth: 1,
    borderColor: "#4a2c2a",
  },
  registerButtonDisabled: { opacity: 0.6 },
  registerButtonText: { color: "white", fontSize: 16, fontWeight: "700" },
  loginLink: {
    color: "#4a2c2a",
    fontSize: 14,
    fontWeight: "700",
    textDecorationLine: "underline",
    textAlign: "center",
  },
})

export default SellerRegisterScreen
